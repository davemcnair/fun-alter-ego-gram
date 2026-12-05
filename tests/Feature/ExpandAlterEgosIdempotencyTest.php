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
use App\Models\Token;
use App\Services\ExpandSignaturedPatternService;
use App\Services\TargetProgress;
use App\Services\TargetSearch;
use App\Services\WordCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Expanding a TargetPattern's signatured patterns into AlterEgos is safe to repeat and marks
 * the words it offered as used.
 */
class ExpandAlterEgosIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    private Target $target;

    private TargetPattern $targetPattern;

    protected function setUp(): void
    {
        parent::setUp();
        config(['search.queue' => null]);

        Token::insert([
            ['name' => 'forename', 'prio' => 1, 'min_length' => 2, 'allow_nearly' => false, 'has_fun' => true, 'has_boring' => true, 'max_multiples' => 1],
        ]);
        $catalog = app(WordCatalog::class);
        $catalog->add('forename', 'jane', 'fun');
        $catalog->add('forename', 'jean', 'fun');

        $dto = SignatureDto::fromWord('Jane');
        $this->target = Target::create([
            'name' => 'Jane',
            'signature_id' => Signature::firstOrCreate(['signature' => $dto->signature], $dto->defaults)->id,
            'normalized_key' => 'jane',
            'status' => TargetStatus::filterable,
        ]);
        $this->targetPattern = TargetPattern::create([
            'target_id' => $this->target->id,
            'pattern_id' => Pattern::create([
                'template' => '{forename}', 'popularity_rank' => 1, 'pattern_type' => 'standard',
                'min_total_length' => 2, 'forename_count' => 1, 'surname_count' => 0,
                'has_title' => false, 'has_initials' => false, 'has_prefix' => false, 'has_suffix' => false, 'has_honorific' => false,
            ])->id,
            'popularity_rank' => 1,
            'status' => TargetPatternStatus::PENDING,
        ]);

        app(TargetSearch::class)->resume($this->target);
    }

    public function test_expansion_creates_one_alter_ego_per_word_and_marks_words_used(): void
    {
        $this->assertSame(TargetPatternStatus::FILLED, $this->targetPattern->fresh()->status);
        $this->assertEqualsCanonicalizing(['Jane', 'Jean'], $this->targetPattern->alterEgos()->pluck('phrase')->all());
        $this->assertSame(2, $this->target->tokenSignatureWords()->where('usedInPhrase', true)->count());
    }

    public function test_re_expanding_adds_no_duplicates_and_keeps_stars(): void
    {
        app(TargetProgress::class)->setStarred($this->target, 'Jean', true);
        $this->targetPattern->update(['status' => TargetPatternStatus::PROCESSING]);

        app(ExpandSignaturedPatternService::class)->expandSignaturedPatterns($this->targetPattern->id);

        $this->assertSame(TargetPatternStatus::FILLED, $this->targetPattern->fresh()->status);
        $this->assertSame(2, AlterEgo::count());
        $this->assertSame(['Jean'], AlterEgo::where('starred', true)->pluck('phrase')->all());
    }
}
