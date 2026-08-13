<?php

namespace App\Http\Requests\Translation;

use App\Repositories\Contracts\LanguageRepositoryInterface;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTranslationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'translations' => ['sometimes', 'array', 'min:1'],
            'translations.*' => ['required', 'string', 'max:65535'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['string', 'max:100'],
        ];
    }

    public function withValidator(ValidatorContract $validator): void
    {
        $validator->after(function (ValidatorContract $validator) {
            $this->assertLocalesAreRegistered($validator);
        });
    }

    private function assertLocalesAreRegistered(ValidatorContract $validator): void
    {
        if (! $this->has('translations')) {
            return;
        }

        $registered = app(LanguageRepositoryInterface::class)->all()->pluck('code')->all();

        foreach ((array) $this->input('translations', []) as $localeCode => $content) {
            if (! in_array($localeCode, $registered, true)) {
                $validator->errors()->add(
                    "translations.{$localeCode}",
                    "The locale [{$localeCode}] is not a registered language. Create it via POST /api/languages first."
                );
            }
        }
    }
}
