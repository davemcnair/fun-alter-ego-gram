<?php

namespace Tests\Feature;

use App\Dtos\SignatureDto;
use App\Enums\TargetStatus;
use App\Models\Signature;
use App\Models\Target;
use App\Models\Token;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TargetShowPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Token::insert([
            ['name' => 'forename', 'prio' => 1, 'min_length' => 2, 'allow_nearly' => false, 'has_fun' => true, 'has_boring' => true, 'max_multiples' => 1],
            ['name' => 'surname', 'prio' => 2, 'min_length' => 2, 'allow_nearly' => false, 'has_fun' => true, 'has_boring' => false, 'max_multiples' => 1],
        ]);
    }

    public function test_show_renders_remainder_explorer_inventor_desk(): void
    {
        $dto = SignatureDto::fromWord('Jane');
        $sig = Signature::firstOrCreate(['signature' => $dto->signature], $dto->defaults);
        $target = Target::create([
            'name' => 'Jane',
            'signature_id' => $sig->id,
            'normalized_key' => 'jane',
            'status' => TargetStatus::filterable,
        ]);

        $this->get(route('targets.show', $target))
            ->assertOk()
            ->assertSee('Remainder explorer')
            ->assertSee('Invent a catalog word')
            ->assertSee('Token · list · n')
            ->assertSee('target-show-layout', false)
            ->assertDontSee('Prototype variant')
            ->assertDontSee('proto-switcher');
    }
}
