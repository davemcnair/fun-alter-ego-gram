<?php

namespace Tests\Feature;

use App\Dtos\SignatureDto;
use App\Enums\TargetStatus;
use App\Jobs\FillPatternSignaturesJob;
use App\Models\Pattern;
use App\Models\Signature;
use App\Models\Target;
use App\Models\TargetPattern;
use App\Models\Token;
use App\Services\WordCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class TargetFillNewMatchesTest extends TestCase
{
    use RefreshDatabase;

    private function makeTarget(): Target
    {
        Token::insert([
            ['name' => 'forename', 'prio' => 1, 'min_length' => 2, 'allow_nearly' => false, 'has_fun' => true, 'has_boring' => true, 'max_multiples' => 1],
        ]);
        $dto = SignatureDto::fromWord('Jane');
        $sig = Signature::firstOrCreate(['signature' => $dto->signature], $dto->defaults);
        $target = Target::create([
            'name' => 'Jane',
            'signature_id' => $sig->id,
            'normalized_key' => 'jane',
            'status' => TargetStatus::processed,
            'matches_seen_at' => now()->subDay(),
        ]);
        $pattern = Pattern::create([
            'template' => '{forename}',
            'popularity_rank' => 1,
            'pattern_type' => 'standard',
            'min_total_length' => 2,
            'forename_count' => 1,
            'surname_count' => 0,
            'has_title' => false,
            'has_initials' => false,
            'has_prefix' => false,
            'has_suffix' => false,
            'has_honorific' => false,
        ]);
        TargetPattern::create([
            'target_id' => $target->id,
            'pattern_id' => $pattern->id,
            'popularity_rank' => 1,
            'status' => 'pending',
        ]);

        return $target;
    }

    public function test_fill_with_new_words_resumes_search_and_marks_matches_seen(): void
    {
        $target = $this->makeTarget();
        app(WordCatalog::class)->add('forename', 'jane', 'fun');

        Config::set('search.queue', 'test');
        Bus::fake();

        $this->postJson(route('api.targets.process-new-matches', $target))
            ->assertOk()
            ->assertJson(['ok' => true]);

        Bus::assertDispatched(FillPatternSignaturesJob::class);
        $this->assertTrue($target->fresh()->matches_seen_at->isToday());
    }
}
