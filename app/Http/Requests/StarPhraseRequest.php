<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Star or unstar one AlterEgo phrase on a Target.
 */
class StarPhraseRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'phrase' => ['required', 'string'],
        ];
    }
}
