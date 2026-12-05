<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Create or edit a Token word in the Word catalog.
 */
class SaveWordRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'word' => ['required', 'string', 'max:100'],
            'token_type' => ['required', 'string', 'max:50'],
            'list_type' => ['required', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'word' => 'Word',
            'token_type' => 'Token type',
            'list_type' => 'List type',
        ];
    }
}
