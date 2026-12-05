<?php

namespace Tests\Feature;

use App\Dtos\SignatureDto;
use App\Enums\TargetStatus;
use App\Models\Signature;
use App\Models\Target;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * Every /api failure is {"ok": false, "error": "..."}; validation failures add "errors".
 */
class ApiErrorFormatTest extends TestCase
{
    use RefreshDatabase;

    private function makeTarget(): Target
    {
        $dto = SignatureDto::fromWord('Jane');
        $sig = Signature::firstOrCreate(['signature' => $dto->signature], $dto->defaults);

        return Target::create([
            'name' => 'Jane',
            'signature_id' => $sig->id,
            'normalized_key' => 'jane',
            'status' => TargetStatus::processed,
        ]);
    }

    public function test_validation_failure_has_ok_false_first_message_and_field_errors(): void
    {
        $target = $this->makeTarget();

        // Plain post (no Accept: application/json), as page scripts send it.
        $this->post(route('api.targets.star', $target), [])
            ->assertStatus(422)
            ->assertExactJson([
                'ok' => false,
                'error' => 'The phrase field is required.',
                'errors' => ['phrase' => ['The phrase field is required.']],
            ]);
    }

    public function test_add_word_rejects_list_types_other_than_ok_or_fun(): void
    {
        $target = $this->makeTarget();

        $this->postJson(route('api.targets.add-word', $target), ['token_type' => 'forename', 'word' => 'jane', 'list_type' => 'Boring'])
            ->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error', 'The selected list type is invalid.');
    }

    public function test_missing_model_is_a_json_404(): void
    {
        $this->post('/api/targets/999999/star', ['phrase' => 'x'])
            ->assertNotFound()
            ->assertExactJson(['ok' => false, 'error' => 'Not found.']);
    }

    public function test_unknown_api_path_is_a_json_404(): void
    {
        $this->get('/api/nope')
            ->assertNotFound()
            ->assertExactJson(['ok' => false, 'error' => 'Not found.']);
    }

    public function test_unexpected_exception_is_a_json_500(): void
    {
        Route::get('/api/test-boom', fn () => throw new RuntimeException('boom'));
        config(['app.debug' => false]);

        $this->get('/api/test-boom')
            ->assertStatus(500)
            ->assertExactJson(['ok' => false, 'error' => 'Server error.']);
    }
}
