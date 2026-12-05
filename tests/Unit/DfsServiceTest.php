<?php

namespace Tests\Unit;

use App\Models\TargetTokenSignature;
use App\Services\DfsService;
use PHPUnit\Framework\TestCase;

class DfsServiceTest extends TestCase
{
    /**
     * Candidates per Token id, as words; ids are assigned in order across all Tokens.
     *
     * @param  array<int, list<string>>  $wordsByTokenId
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, string>}
     */
    private function candidates(array $wordsByTokenId): array
    {
        $grouped = [];
        $wordById = [];
        $nextId = 1;
        foreach ($wordsByTokenId as $tokenId => $words) {
            $group = ['targetTokenSignatures' => [], 'precomputedLetterCounts' => [], 'maxLetterCounts' => [], 'idsByLetterCountsKey' => []];
            foreach ($words as $i => $word) {
                $tts = new TargetTokenSignature;
                $tts->id = $nextId++;
                $counts = array_count_values(str_split($word));
                ksort($counts);
                $group['targetTokenSignatures'][$i] = $tts;
                $group['precomputedLetterCounts'][$i] = $counts;
                $group['idsByLetterCountsKey'][DfsService::letterCountsKey($counts)] ??= $tts->id;
                foreach ($counts as $ch => $n) {
                    $group['maxLetterCounts'][$ch] = max($group['maxLetterCounts'][$ch] ?? 0, $n);
                }
                $wordById[$tts->id] = $word;
            }
            $grouped[$tokenId] = $group;
        }

        return [$grouped, $wordById];
    }

    /**
     * Every exact filling, by brute force over all candidate combinations.
     *
     * @param  array<int, int>  $positions  slot position => Token id
     * @param  array<int, list<string>>  $wordsByTokenId
     * @return list<string>
     */
    private function bruteForce(array $positions, array $wordsByTokenId, string $target): array
    {
        $fillings = [[]];
        foreach ($positions as $pos => $tokenId) {
            $next = [];
            foreach ($fillings as $filling) {
                foreach ($wordsByTokenId[$tokenId] as $word) {
                    $next[] = $filling + [$pos => $word];
                }
            }
            $fillings = $next;
        }
        $sorted = fn (string $s) => implode('', (fn ($a) => [sort($a), $a][1])(str_split($s)));
        $out = [];
        foreach ($fillings as $filling) {
            if ($sorted(implode('', $filling)) === $sorted($target)) {
                ksort($filling);
                $out[] = implode(' ', $filling);
            }
        }
        sort($out);

        return $out;
    }

    /**
     * @param  array<int, int>  $positions
     * @param  array<int, list<string>>  $wordsByTokenId
     * @return list<string>
     */
    private function dfs(array $positions, array $wordsByTokenId, string $target): array
    {
        [$grouped, $wordById] = $this->candidates($wordsByTokenId);
        $needed = array_count_values(str_split($target));
        ksort($needed);
        $out = [];
        foreach ((new DfsService)->dfs($positions, $needed, $grouped, []) as $chosen) {
            ksort($chosen);
            $out[] = implode(' ', array_map(fn ($id) => $wordById[$id], $chosen));
        }
        sort($out);

        return $out;
    }

    public function test_finds_exactly_the_brute_force_fillings_including_repeated_slots(): void
    {
        // Token 1 = forename, 2 = surname; Pattern {forename}{surname:2}.
        $words = [
            1 => ['ivor', 'ian', 'ina', 'tom', 'rita'],
            2 => ['tuna', 'nut', 'acne', 'nice', 'cute', 'niece', 'tune', 'can', 'ant', 'rot'],
        ];
        $positions = [0 => 1, 1 => 2, 2 => 2];
        $target = 'ivortunaniece';

        $expected = $this->bruteForce($positions, $words, $target);

        $this->assertNotEmpty($expected);
        $this->assertSame($expected, $this->dfs($positions, $words, $target));
    }

    public function test_last_slot_must_use_up_every_leftover_letter(): void
    {
        $words = [1 => ['ab'], 2 => ['c', 'cd']];
        $positions = [0 => 1, 1 => 2];

        $this->assertSame(['ab cd'], $this->dfs($positions, $words, 'abcd'));
        $this->assertSame([], $this->dfs($positions, $words, 'abcde'));
    }

    public function test_letter_counts_key_is_order_independent(): void
    {
        $this->assertSame('a2b1', DfsService::letterCountsKey(['b' => 1, 'a' => 2]));
        $this->assertSame(DfsService::letterCountsKey(['a' => 2, 'b' => 1]), DfsService::letterCountsKey(['b' => 1, 'a' => 2]));
    }
}
