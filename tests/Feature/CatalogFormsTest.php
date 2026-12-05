<?php

namespace Tests\Feature;

use App\Models\Pattern;
use App\Models\Token;
use App\Models\TokenSignatureWord;
use App\Services\WordCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Word and Pattern catalog edit forms are web routes: they need the session for
 * old input, validation errors and flash messages.
 */
class CatalogFormsTest extends TestCase
{
    use RefreshDatabase;

    private function makeWord(): TokenSignatureWord
    {
        Token::insert([
            ['name' => 'forename', 'prio' => 1, 'min_length' => 2, 'allow_nearly' => false, 'has_fun' => true, 'has_boring' => true, 'max_multiples' => 1],
        ]);

        return app(WordCatalog::class)->add('forename', 'jane', 'ok');
    }

    private function makePattern(): Pattern
    {
        return Pattern::create([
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
    }

    public function test_word_edit_page_renders_and_update_redirects_with_status(): void
    {
        $word = $this->makeWord();

        $this->get(route('words.edit', $word))
            ->assertOk()
            ->assertSee(route('words.update', $word), false);

        $this->put(route('words.update', $word), ['word' => 'jean', 'token_type' => 'forename', 'list_type' => 'fun'])
            ->assertRedirect(route('words.index'))
            ->assertSessionHas('status', 'Word updated.');
    }

    public function test_word_update_validation_errors_return_to_the_form(): void
    {
        $word = $this->makeWord();

        $this->from(route('words.edit', $word))
            ->put(route('words.update', $word), ['word' => '', 'token_type' => 'forename', 'list_type' => 'ok'])
            ->assertRedirect(route('words.edit', $word))
            ->assertSessionHasErrors('word');
    }

    public function test_word_delete_redirects_with_status(): void
    {
        $word = $this->makeWord();

        $this->delete(route('words.destroy', $word))
            ->assertRedirect(route('words.index'))
            ->assertSessionHas('status', 'Word deleted.');
    }

    public function test_pattern_edit_page_renders_and_shows_validation_errors(): void
    {
        $pattern = $this->makePattern();

        $this->get(route('patterns.edit', $pattern))
            ->assertOk()
            ->assertSee(route('patterns.update', $pattern), false);

        $this->from(route('patterns.edit', $pattern))
            ->put(route('patterns.update', $pattern), ['template' => ''])
            ->assertRedirect(route('patterns.edit', $pattern))
            ->assertSessionHasErrors(['template', 'popularity_rank']);
    }

    public function test_pattern_update_keeps_its_own_template_unique(): void
    {
        $pattern = $this->makePattern();

        $this->put(route('patterns.update', $pattern), [
            'template' => '{forename}',
            'popularity_rank' => 2,
            'min_total_length' => 2,
            'forename_count' => 1,
            'surname_count' => 0,
        ])->assertRedirect(route('patterns.index'))
            ->assertSessionHas('status', 'Pattern updated.');

        $this->assertSame(2, $pattern->fresh()->popularity_rank);
    }

    public function test_home_redirects_to_targets(): void
    {
        $this->get('/')->assertRedirect('/targets');
    }
}
