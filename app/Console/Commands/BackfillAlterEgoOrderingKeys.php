<?php

namespace App\Console\Commands;

use App\Services\ExpandSignaturedPatternService;
use Illuminate\Console\Attributes\AsCommand;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[AsCommand(name: 'alter-egos:backfill-ordering-keys', description: 'Set ordering_key on AlterEgos expanded before Reorderings existed, so Target show can group them')]
class BackfillAlterEgoOrderingKeys extends Command
{
    protected $signature = 'alter-egos:backfill-ordering-keys {--target= : Only this Target id}';

    public function handle(ExpandSignaturedPatternService $expansion): int
    {
        $targetPatternIds = DB::table('alter_egos as ae')
            ->join('target_signatured_patterns as tsp', 'tsp.id', '=', 'ae.target_signatured_pattern_id')
            ->join('target_patterns as tp', 'tp.id', '=', 'tsp.target_pattern_id')
            ->whereNull('ae.ordering_key')
            ->when($this->option('target'), fn ($q, $id) => $q->where('tp.target_id', (int) $id))
            ->distinct()
            ->orderBy('tsp.target_pattern_id')
            ->pluck('tsp.target_pattern_id');

        if ($targetPatternIds->isEmpty()) {
            $this->info('Every AlterEgo already has an ordering key.');

            return self::SUCCESS;
        }

        $updated = 0;
        $this->withProgressBar($targetPatternIds, function (int $id) use ($expansion, &$updated) {
            $updated += $expansion->backfillOrderingKeys($id);
        });
        $this->newLine();

        $left = DB::table('alter_egos')->whereNull('ordering_key')->count();
        $this->info("Set ordering keys on {$updated} AlterEgos across {$targetPatternIds->count()} Target patterns.");
        if ($left > 0) {
            $this->warn("{$left} AlterEgos still have none: their words have since changed, so their phrase no longer matches an expansion. They are shown ungrouped.");
        }

        return self::SUCCESS;
    }
}
