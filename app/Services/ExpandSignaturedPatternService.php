<?php

namespace App\Services;

use App\Dtos\PhraseDto;
use App\Dtos\WordDto;
use App\Enums\TargetPatternStatus;
use App\Enums\TargetStatus;
use App\Models\AlterEgo;
use App\Models\Target;
use App\Models\TargetPattern;
use App\Models\TargetSignaturedPattern;
use App\Models\TargetTokenSignatureWord;
use App\Support\Metrics;
use App\Support\NameNormalizer;
use Generator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class ExpandSignaturedPatternService
{
    /** Rows per batched write; 9 columns x 500 stays well under SQLite's bound-parameter limit. */
    private const INSERT_CHUNK = 500;

    public function expandSignaturedPatterns(int $targetPatternId): void
    {
        $targetPattern = $this->loadForExpansion($targetPatternId);

        if (! $targetPattern) {
            return;
        }

        /** @var Target $target */
        $target = $targetPattern->target;

        if ($targetPattern->status === TargetPatternStatus::FILLED) {
            return;
        }

        $targetPattern->status = TargetPatternStatus::PROCESSING;
        $targetPattern->save();

        $timer = Metrics::start('expand_duration_ms', [
            'target_id' => $target->id,
            'target_pattern_id' => $targetPattern->id,
        ]);

        $createdCount = 0;
        $usedTokenSignatureWordIds = [];
        $rows = [];
        $now = now();

        // One transaction and batched writes: SQLite commits per statement otherwise, which
        // made expanding a long name's thousands of AlterEgos take minutes.
        DB::transaction(function () use ($targetPattern, $target, $now, &$createdCount, &$usedTokenSignatureWordIds, &$rows) {
            foreach ($this->phrases($targetPattern, $usedTokenSignatureWordIds) as [$targetSignaturedPatternId, $phrase, $orderingKey]) {
                $rows[] = [
                    'target_signatured_pattern_id' => $targetSignaturedPatternId,
                    'phrase' => $phrase->phrase,
                    'ordering_key' => $orderingKey,
                    'isFun' => $phrase->isFun,
                    'hasBoring' => $phrase->hasBoring,
                    'hasDeferred' => $phrase->hasDeferred,
                    'starred' => $phrase->starred,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $createdCount++;

                if (count($rows) >= self::INSERT_CHUNK) {
                    $this->insertAlterEgos($rows);
                    $rows = [];
                }
            }
            $this->insertAlterEgos($rows);

            // Mark every word offered by this Pattern's fillings as used for the Target.
            foreach (array_chunk(array_keys($usedTokenSignatureWordIds), self::INSERT_CHUNK) as $ids) {
                TargetTokenSignatureWord::where('target_id', $target->id)
                    ->whereIn('token_signature_word_id', $ids)
                    ->where('usedInPhrase', false)
                    ->update(['usedInPhrase' => true]);
            }
        });

        // Mark as done after expansion
        $targetPattern->status = TargetPatternStatus::FILLED;
        $targetPattern->finished_at = now();
        $targetPattern->save();

        // Update parent Target status
        try {
            $remaining = TargetPattern::where('target_id', $target->id)
                ->whereIn('status', [
                    TargetPatternStatus::PROCESSING,
                    TargetPatternStatus::DEFERRED,
                ])
                ->count();

            $target->status = $remaining === 0
                ? TargetStatus::processed
                : TargetStatus::processing;
            $target->save();
        } catch (Throwable $e) {
            Log::warning('Failed to update Target status for '.$target->id.': '.$e->getMessage());
        }

        Metrics::counter('phrases_generated', $createdCount, [
            'target_id' => $target->id,
            'target_pattern_id' => $targetPattern->id,
        ]);

        $durationMs = Metrics::end($timer, [
            'target_id' => $target->id,
            'target_pattern_id' => $targetPattern->id,
            'generated' => $createdCount,
        ]);

        try {
            $dur = (int) $durationMs;
            if ($dur > 0 && $dur <= 3_600_000) {
                $targetPattern->elapsed_ms = $dur;
                $targetPattern->save();
            }
        } catch (Throwable $e) { /* ignore */
        }

        Log::info('expand.complete', [
            'target_id' => $target->id,
            'target_pattern_id' => $targetPattern->id,
            'generated' => $createdCount,
            'duration_ms' => $durationMs,
        ]);

        try {
            $target->last_processed_matches_at = now();
            $target->save();
        } catch (Throwable $e) {
            Log::warning('Failed updating last_processed_matches_at for target '.$target->id.': '.$e->getMessage());
        }
    }

    /**
     * Set ordering_key on a filled TargetPattern's existing AlterEgos that lack one (rows from
     * before the column existed). Only updates rows that exist; never creates AlterEgos.
     *
     * @return int AlterEgos updated
     */
    public function backfillOrderingKeys(int $targetPatternId): int
    {
        $targetPattern = $this->loadForExpansion($targetPatternId);
        if (! $targetPattern) {
            return 0;
        }

        // Match on letters only: older AlterEgos were stored before phrases were title-cased and
        // hyphenated. Within one signatured pattern every slot's word length is fixed, so the
        // letter sequence still identifies exactly one phrase.
        $matchKey = fn (int $targetSignaturedPatternId, string $phrase) => $targetSignaturedPatternId.'|'.NameNormalizer::letterString($phrase);
        $missing = AlterEgo::query()
            ->whereIn('target_signatured_pattern_id', $targetPattern->signaturedPatterns->pluck('id'))
            ->whereNull('ordering_key')
            ->get(['id', 'target_signatured_pattern_id', 'phrase'])
            ->keyBy(fn (AlterEgo $ae) => $matchKey($ae->target_signatured_pattern_id, $ae->phrase));
        if ($missing->isEmpty()) {
            return 0;
        }

        $updated = 0;
        $unusedWordIds = [];
        DB::transaction(function () use ($targetPattern, $missing, $matchKey, &$updated, &$unusedWordIds) {
            foreach ($this->phrases($targetPattern, $unusedWordIds) as [$targetSignaturedPatternId, $phrase, $orderingKey]) {
                $alterEgo = $missing->pull($matchKey($targetSignaturedPatternId, $phrase->phrase));
                if ($alterEgo) {
                    AlterEgo::whereKey($alterEgo->id)->update(['ordering_key' => $orderingKey]);
                    $updated++;
                }
            }
        });

        return $updated;
    }

    private function loadForExpansion(int $targetPatternId): ?TargetPattern
    {
        return TargetPattern::with([
            'signaturedPatterns.targetTokenSignatures.tokenSignature.token',
            'signaturedPatterns.targetTokenSignatures.tokenSignature.words',
        ])->find($targetPatternId);
    }

    /**
     * Every AlterEgo phrase a TargetPattern's signatured patterns expand to, one word per slot,
     * with its ordering key (the word ids, sorted: equal keys mean Reorderings of each other).
     * Collects every word offered into $offeredTokenSignatureWordIds.
     *
     * @param  array<int, true>  $offeredTokenSignatureWordIds
     * @return Generator<int, array{0: int, 1: PhraseDto, 2: string}>
     */
    private function phrases(TargetPattern $targetPattern, array &$offeredTokenSignatureWordIds): Generator
    {
        /** @var TargetSignaturedPattern $targetSignaturedPattern */
        foreach ($targetPattern->signaturedPatterns as $targetSignaturedPattern) {
            $wordsByPosition = [];
            foreach ($targetSignaturedPattern->targetTokenSignatures as $targetTokenSignature) {
                $position = $targetTokenSignature->pivot->position;
                $tokenName = $targetTokenSignature->tokenSignature->token->name;
                $wordsByPosition[$position] = [];
                foreach ($targetTokenSignature->tokenSignature->words as $tokenSignatureWord) {
                    $wordsByPosition[$position][] = new WordDto(
                        $tokenName,
                        $tokenSignatureWord->word,
                        $tokenSignatureWord->list_type,
                        $tokenSignatureWord->is_promotable,
                        $tokenSignatureWord->id,
                        $tokenSignatureWord->is_deferred,
                        true,
                    );
                    $offeredTokenSignatureWordIds[$tokenSignatureWord->id] = true;
                }
            }
            ksort($wordsByPosition);

            foreach ($this->generateWordCombinations($wordsByPosition) as $wordCombination) {
                $wordIds = array_map(fn (WordDto $w) => (int) $w->id, $wordCombination);
                sort($wordIds);
                yield [$targetSignaturedPattern->id, PhraseDto::fromWords($wordCombination), implode(',', $wordIds)];
            }
        }
    }

    /**
     * Insert AlterEgo rows, skipping any that already exist (unique on signatured pattern +
     * phrase), so re-running an expansion is as idempotent as firstOrCreate was.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function insertAlterEgos(array $rows): void
    {
        if ($rows !== []) {
            AlterEgo::insertOrIgnore($rows);
        }
    }

    /**
     * Generate all combinations of words, taking one word from each position.
     *
     * @param  array<int, array<WordDto>>  $wordsByPosition
     * @return array<array<WordDto>>
     */
    private function generateWordCombinations(array $wordsByPosition): array
    {
        if (empty($wordsByPosition)) {
            return [];
        }

        // Get positions in order
        $positions = array_keys($wordsByPosition);
        $combinations = [[]];

        foreach ($positions as $position) {
            $newCombinations = [];

            foreach ($combinations as $combination) {
                foreach ($wordsByPosition[$position] as $word) {
                    $newCombination = $combination;
                    $newCombination[] = $word;
                    $newCombinations[] = $newCombination;
                }
            }

            $combinations = $newCombinations;
        }

        return $combinations;
    }
}
