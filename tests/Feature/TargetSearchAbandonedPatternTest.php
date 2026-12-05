<?php

namespace Tests\Feature;

use App\Dtos\SignatureDto;
use App\Enums\TargetPatternStatus;
use App\Enums\TargetStatus;
use App\Models\AlterEgo;
use App\Models\Pattern;
use App\Models\Signature;
use App\Models\Target;
use App\Models\TargetPattern;
use App\Models\TargetSignaturedPattern;
use App\Models\Token;
use App\Services\TargetProgress;
use App\Services\TargetSearch;
use App\Services\WordCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * A TargetPattern left "processing" by a killed run is retried by the next Target search.
 */
class TargetSearchAbandonedPatternTest extends TestCase
{
    use RefreshDatabase;

    private Target $target;

    private TargetPattern $targetPattern;

    protected function setUp(): void
    {
        parent::setUp();
        config(['search.queue' => null]); // fill and expand inline

        Token::insert([
            ['name' => 'forename', 'prio' => 1, 'min_length' => 2, 'allow_nearly' => false, 'has_fun' => true, 'has_boring' => true, 'max_multiples' => 1],
        ]);
        app(WordCatalog::class)->add('forename', 'jane', 'fun');

        $dto = SignatureDto::fromWord('Jane');
        $this->target = Target::create([
            'name' => 'Jane',
            'signature_id' => Signature::firstOrCreate(['signature' => $dto->signature], $dto->defaults)->id,
            'normalized_key' => 'jane',
            'status' => TargetStatus::filterable,
        ]);
        $pattern = Pattern::create([
            'template' => '{forename}', 'popularity_rank' => 1, 'pattern_type' => 'standard',
            'min_total_length' => 2, 'forename_count' => 1, 'surname_count' => 0,
            'has_title' => false, 'has_initials' => false, 'has_prefix' => false, 'has_suffix' => false, 'has_honorific' => false,
        ]);
        $this->targetPattern = TargetPattern::create([
            'target_id' => $this->target->id, 'pattern_id' => $pattern->id, 'popularity_rank' => 1,
            'status' => TargetPatternStatus::PENDING,
        ]);

        // A normal, complete run: one signatured pattern, AlterEgo "jane".
        app(TargetSearch::class)->resume($this->target);
        $this->assertSame(TargetPatternStatus::FILLED, $this->targetPattern->fresh()->status);
        $this->assertSame(1, $this->targetPattern->signaturedPatterns()->count());
    }

    /**
     * Make the TargetPattern look like its run was killed mid-fill: still processing, last
     * touched $minutesAgo, with a partial duplicate signatured pattern already saved.
     */
    private function simulateKilledRun(int $minutesAgo): void
    {
        $partial = TargetSignaturedPattern::create(['target_pattern_id' => $this->targetPattern->id]);
        DB::table('target_signatured_pattern_target_token_signature')->insert([
            'target_signatured_pattern_id' => $partial->id,
            'target_token_signature_id' => $this->target->tokenSignatures()->value('id'),
            'position' => 0,
        ]);
        DB::table('target_patterns')->where('id', $this->targetPattern->id)->update([
            'status' => TargetPatternStatus::PROCESSING->value,
            'updated_at' => now()->subMinutes($minutesAgo),
        ]);
    }

    public function test_abandoned_pattern_is_refilled_without_duplicates(): void
    {
        $this->simulateKilledRun(minutesAgo: 60);
        $this->assertSame(2, $this->targetPattern->signaturedPatterns()->count());

        app(TargetSearch::class)->resume($this->target);

        $fresh = $this->targetPattern->fresh();
        $this->assertSame(TargetPatternStatus::FILLED, $fresh->status);
        $this->assertSame(1, $fresh->signaturedPatterns()->count());
        $this->assertSame(['Jane'], $fresh->alterEgos()->pluck('phrase')->all());
    }

    public function test_recent_processing_pattern_is_left_alone(): void
    {
        $this->simulateKilledRun(minutesAgo: 2);

        app(TargetSearch::class)->resume($this->target);

        $fresh = $this->targetPattern->fresh();
        $this->assertSame(TargetPatternStatus::PROCESSING, $fresh->status);
        $this->assertSame(2, $fresh->signaturedPatterns()->count());
    }

    public function test_starred_phrase_stays_starred_after_retry(): void
    {
        // The setUp TargetPattern ({forename}) is filled with the AlterEgo "Jane". The run of a
        // second Pattern that yields the same phrase was killed, leaving it with a partial copy.
        $this->targetPattern = TargetPattern::create([
            'target_id' => $this->target->id,
            'pattern_id' => Pattern::create([
                'template' => '{forename}{forename}', 'popularity_rank' => 2, 'pattern_type' => 'standard',
                'min_total_length' => 4, 'forename_count' => 2, 'surname_count' => 0,
                'has_title' => false, 'has_initials' => false, 'has_prefix' => false, 'has_suffix' => false, 'has_honorific' => false,
            ])->id,
            'popularity_rank' => 2,
            'status' => TargetPatternStatus::PENDING,
        ]);
        $this->simulateKilledRun(minutesAgo: 60);
        AlterEgo::create([
            'target_signatured_pattern_id' => $this->targetPattern->signaturedPatterns()->value('id'),
            'phrase' => 'Jane',
        ]);

        // Starring flags every copy of the phrase on the Target, including the stuck one.
        app(TargetProgress::class)->setStarred($this->target, 'Jane', true);
        $this->assertSame(2, $this->target->alterEgos()->where('starred', true)->count());

        app(TargetSearch::class)->resume($this->target);

        $this->assertSame(0, $this->targetPattern->fresh()->alterEgos()->count(), 'partial copy removed');
        $this->assertSame(['Jane'], $this->target->alterEgos()->where('starred', true)->pluck('phrase')->unique()->values()->all(), 'phrase still starred');
    }
}
