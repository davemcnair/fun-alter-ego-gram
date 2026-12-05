<?php

namespace Tests\Feature;

use App\Models\AlterEgo;
use App\Models\Pattern;
use App\Models\Token;
use App\Services\PatternCatalog;
use App\Services\TargetSearch;
use App\Services\WordCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * {surname:2} on its own is a Pattern: a double-barrelled surname such as "Tuna-Niece".
 */
class StandaloneDoubleSurnamePatternTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['search.queue' => null]);
        Token::insert([
            ['name' => 'forename', 'prio' => 1, 'min_length' => 2, 'allow_nearly' => false, 'has_fun' => true, 'has_boring' => true, 'max_multiples' => 2],
            ['name' => 'surname', 'prio' => 2, 'min_length' => 2, 'allow_nearly' => false, 'has_fun' => true, 'has_boring' => false, 'max_multiples' => 4],
        ]);
    }

    private function runMigration(): void
    {
        (require database_path('migrations/2026_12_05_000001_add_standalone_double_surname_pattern.php'))->up();
    }

    public function test_migration_adds_it_to_an_existing_catalog_as_a_standard_pattern(): void
    {
        Pattern::create(['template' => '{forename}{surname}', 'popularity_rank' => 1, 'pattern_type' => 'standard', 'min_total_length' => 4, 'forename_count' => 1, 'surname_count' => 1]);

        $this->runMigration();
        $this->runMigration(); // idempotent

        $pattern = Pattern::where('template', '{surname:2}')->sole();
        $this->assertSame('standard', $pattern->pattern_type);
        $this->assertSame(2, (int) $pattern->surname_count);
        $this->assertSame(0, (int) $pattern->forename_count);
    }

    public function test_migration_leaves_an_empty_catalog_to_the_seeder(): void
    {
        $this->runMigration();

        $this->assertSame(0, Pattern::count());
    }

    public function test_seeder_file_includes_it(): void
    {
        $rows = json_decode(file_get_contents(resource_path('patterns/patterns.json')), true);

        $this->assertContains('{surname:2}', array_column($rows, 'template'));
    }

    public function test_generator_keeps_it_but_no_other_surname_only_pattern(): void
    {
        $templates = array_column(app(PatternCatalog::class)->generate(dryRun: true)['list'], 'template');

        $this->assertContains('{surname:2}', $templates);
        $this->assertNotContains('{surname}', $templates);
        $this->assertNotContains('{surname:3}', $templates);
        $this->assertContains('{forename}{surname:2}', $templates);
    }

    public function test_target_search_finds_double_barrelled_alter_egos(): void
    {
        Pattern::create(['template' => '{surname:2}', 'popularity_rank' => 31, 'pattern_type' => 'standard', 'min_total_length' => 4, 'forename_count' => 0, 'surname_count' => 2]);
        $catalog = app(WordCatalog::class);
        $catalog->add('surname', 'tuna', 'fun');
        $catalog->add('surname', 'niece', 'fun');

        app(TargetSearch::class)->search('Tuna Niece');

        $this->assertEqualsCanonicalizing(['Niece-Tuna', 'Tuna-Niece'], AlterEgo::pluck('phrase')->all());
    }
}
