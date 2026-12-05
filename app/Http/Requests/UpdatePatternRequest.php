<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePatternRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'template' => ['required', 'string', 'max:255', Rule::unique('patterns', 'template')->ignore($this->route('pattern'))],
            'popularity_rank' => ['required', 'integer', 'min:1'],
            'min_total_length' => ['required', 'integer', 'min:0'],
            'forename_count' => ['required', 'integer', 'min:0'],
            'surname_count' => ['required', 'integer', 'min:0'],
            'has_title' => ['nullable', 'boolean'],
            'has_initials' => ['nullable', 'boolean'],
            'has_prefix' => ['nullable', 'boolean'],
            'has_suffix' => ['nullable', 'boolean'],
            'has_honorific' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['template' => 'Pattern'];
    }
}
