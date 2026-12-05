<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Add word on Target show: a new fun/ok Token word for the Word catalog.
 */
class AddWordRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'list_type' => strtolower(trim((string) ($this->input('list_type') ?? 'ok'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'token_type' => ['required', 'string'],
            'word' => ['required', 'string'],
            'list_type' => ['required', 'in:ok,fun'],
        ];
    }
}
