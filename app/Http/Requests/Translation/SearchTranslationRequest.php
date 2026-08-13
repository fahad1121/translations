<?php

namespace App\Http\Requests\Translation;

use Illuminate\Foundation\Http\FormRequest;

class SearchTranslationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'key' => ['sometimes', 'string', 'max:191'],
            'content' => ['sometimes', 'string', 'max:255'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['string', 'max:100'],
            'locale' => ['sometimes', 'string', 'max:10'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'cursor' => ['sometimes', 'string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('tags') && is_string($this->input('tags'))) {
            $this->merge([
                'tags' => array_values(array_filter(array_map('trim', explode(',', (string) $this->input('tags'))))),
            ]);
        }
    }

    public function filters(): array
    {
        return array_filter([
            'key' => $this->input('key'),
            'content' => $this->input('content'),
            'tags' => $this->input('tags'),
            'locale' => $this->input('locale'),
        ], fn ($value) => ! is_null($value) && $value !== [] && $value !== '');
    }

    public function perPage(): int
    {
        return (int) $this->input('per_page', 25);
    }
}
