<?php

namespace Tests\Feature;

use App\Dtos\SignatureDto;
use App\Dtos\TargetShowDto;
use App\Enums\TargetPatternStatus;
use App\Enums\TargetStatus;
use App\Models\AlterEgo;
use App\Models\Pattern;
use App\Models\Signature;
use App\Models\Target;
use App\Models\TargetPattern;
use App\Models\Token;
use App\Services\TargetProgress;
use App\Services\TargetSearch;
use App\Services\WordCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A Pattern with repeated slots yields Reorderings: same words, another order. All are kept;
 * Target show leads with one per group and flags the rest.
 */
class ReorderingsTest extends TestCase
{
    use RefreshDatabase;

    private Target $target;

    protected function setUp(): void
    {
        parent::setUp();
        config(['search.queue' => null]);

        Token::insert([
            ['name' => 'forename', 'prio' => 1, 'min_length' => 2, 'allow_nearly' => false, 'has_fun' => true, 'has_boring' => true, 'max_multiples' => 1],
            ['name' => 'surname', 'prio' => 2, 'min_length' => 2, 'allow_nearly' => false, 'has_fun' => true, 'has_boring' => false, 'max_multiples' => 2],
        ]);
        $catalog = app(WordCatalog::class);
        $catalog->add('forename', 'ivor', 'fun');
        $catalog->add('surname', 'tuna', 'fun');
        $catalog->add('surname', 'niece', 'fun');

        $dto = SignatureDto::fromWord('Ivor Tuna Niece');
        $this->target = Target::create([
            'name' => 'Ivor Tuna Niece',
            'signature_id' => Signature::firstOrCreate(['signature' => $dto->signature], $dto->defaults)->id,
            'normalized_key' => 'ivortunaniece',
            'status' => TargetStatus::filterable,
        ]);
        TargetPattern::create([
            'target_id' => $this->target->id,
            'pattern_id' => Pattern::create([
                'template' => '{forename}{surname:2}', 'popularity_rank' => 1, 'pattern_type' => 'standard',
                'min_total_length' => 6, 'forename_count' => 1, 'surname_count' => 2,
                'has_title' => false, 'has_initials' => false, 'has_prefix' => false, 'has_suffix' => false, 'has_honorific' => false,
            ])->id,
            'popularity_rank' => 1,
            'status' => TargetPatternStatus::PENDING,
        ]);

        app(TargetSearch::class)->resume($this->target);
    }

    /**
     * @return array<string, bool> phrase => isReordering, from the Target show data
     */
    private function shown(): array
    {
        $out = [];
        foreach (TargetShowDto::fromTarget($this->target->fresh())->patternsFilled as $pattern) {
            foreach ($pattern->alterEgos as $phrase) {
                $out[$phrase->phrase] = $phrase->isReordering;
            }
        }
        ksort($out);

        return $out;
    }

    public function test_both_orderings_are_kept_with_the_same_ordering_key(): void
    {
        $alterEgos = AlterEgo::orderBy('phrase')->get();

        $this->assertSame(['Ivor Niece-Tuna', 'Ivor Tuna-Niece'], $alterEgos->pluck('phrase')->all());
        $this->assertNotNull($alterEgos[0]->ordering_key);
        $this->assertSame($alterEgos[0]->ordering_key, $alterEgos[1]->ordering_key);
    }

    public function test_alphabetically_first_ordering_leads_and_the_other_is_a_reordering(): void
    {
        $this->assertSame(['Ivor Niece-Tuna' => false, 'Ivor Tuna-Niece' => true], $this->shown());
        $this->assertSame(1, TargetShowDto::fromTarget($this->target->fresh())->reorderingsCount);
    }

    public function test_a_starred_ordering_leads_its_group(): void
    {
        app(TargetProgress::class)->setStarred($this->target, 'Ivor Tuna-Niece', true);

        $this->assertSame(['Ivor Niece-Tuna' => true, 'Ivor Tuna-Niece' => false], $this->shown());
    }

    public function test_alter_egos_without_a_key_are_never_reorderings(): void
    {
        AlterEgo::query()->update(['ordering_key' => null]);

        $this->assertSame(['Ivor Niece-Tuna' => false, 'Ivor Tuna-Niece' => false], $this->shown());
    }

    public function test_backfill_restores_ordering_keys_without_creating_alter_egos(): void
    {
        $keys = AlterEgo::orderBy('phrase')->pluck('ordering_key', 'phrase')->all();
        AlterEgo::query()->update(['ordering_key' => null]);

        $this->artisan('alter-egos:backfill-ordering-keys')
            ->expectsOutputToContain('Set ordering keys on 2 AlterEgos')
            ->assertSuccessful();

        $this->assertSame($keys, AlterEgo::orderBy('phrase')->pluck('ordering_key', 'phrase')->all());
        $this->assertSame(2, AlterEgo::count());

        $this->artisan('alter-egos:backfill-ordering-keys')
            ->expectsOutputToContain('Every AlterEgo already has an ordering key.')
            ->assertSuccessful();
    }

    public function test_backfill_matches_alter_egos_stored_in_the_old_lowercase_format(): void
    {
        $keys = AlterEgo::orderBy('phrase')->pluck('ordering_key', 'phrase')->all();
        // Older AlterEgos were saved lowercase and space-separated, e.g. "ivor tuna niece".
        foreach (AlterEgo::all() as $alterEgo) {
            $alterEgo->update(['phrase' => strtolower(str_replace('-', ' ', $alterEgo->phrase)), 'ordering_key' => null]);
        }

        $this->artisan('alter-egos:backfill-ordering-keys')->assertSuccessful();

        $this->assertSame(
            [$keys['Ivor Niece-Tuna'], $keys['Ivor Tuna-Niece']],
            [AlterEgo::where('phrase', 'ivor niece tuna')->value('ordering_key'), AlterEgo::where('phrase', 'ivor tuna niece')->value('ordering_key')],
        );
    }

    public function test_target_show_offers_the_reorderings_toggle(): void
    {
        $this->get(route('targets.show', $this->target))
            ->assertOk()
            ->assertSee('Show reorderings (1)');
    }
}
