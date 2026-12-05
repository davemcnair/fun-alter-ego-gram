<?php

namespace App\Dtos;

use App\Models\AlterEgo;
use App\Models\TargetPattern;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

class TargetPatternShowDto extends Data
{
    public function __construct(
        public int $id,
        public string $status,
        public string $template,
        public int $alterEgosCount,
        public int $funAlterEgosCount,
        public int $boringAlterEgosCount,
        public int $deferredAlterEgosCount,
        public Collection $alterEgos,
        public string $elapsed,
    ) {}

    public static function fromTargetPattern(TargetPattern $targetPattern): self
    {
        $reorderingIds = self::reorderingIds($targetPattern->alterEgos);

        $alterEgos = $targetPattern->alterEgos->map(fn ($ae) => new PhraseDto(
            $ae->phrase,
            $ae->isFun,
            $ae->hasBoring,
            $ae->hasDeferred,
            $ae->starred,
            $ae->id,
            isset($reorderingIds[$ae->id]),
        ));

        return new self(
            id: $targetPattern->id,
            status: $targetPattern->status->value,
            template: $targetPattern->pattern->template,
            alterEgosCount: count($alterEgos),
            funAlterEgosCount: count($alterEgos->filter(fn ($ae) => $ae->isFun)),
            boringAlterEgosCount: count($alterEgos->filter(fn ($ae) => $ae->hasBoring)),
            deferredAlterEgosCount: count($alterEgos->filter(fn ($ae) => $ae->hasDeferred)),
            alterEgos: $alterEgos,
            elapsed: number_format(($targetPattern->elapsed_ms ?? 0) / 1000, 1),
        );
    }

    /**
     * Group a Pattern's AlterEgos by ordering key (same words) and return the ids of every one
     * except each group's lead: a starred AlterEgo if the group has one, else the
     * alphabetically first phrase. AlterEgos without a key are never Reorderings.
     *
     * @param  Collection<int, AlterEgo>  $alterEgos
     * @return array<int, true>
     */
    private static function reorderingIds(Collection $alterEgos): array
    {
        $ids = [];
        $groups = $alterEgos->whereNotNull('ordering_key')->groupBy('ordering_key');
        foreach ($groups as $group) {
            if ($group->count() < 2) {
                continue;
            }
            $lead = $group->sort(fn (AlterEgo $a, AlterEgo $b) => [! $a->starred, $a->phrase] <=> [! $b->starred, $b->phrase])->first();
            foreach ($group as $alterEgo) {
                if ($alterEgo->id !== $lead->id) {
                    $ids[$alterEgo->id] = true;
                }
            }
        }

        return $ids;
    }
}
