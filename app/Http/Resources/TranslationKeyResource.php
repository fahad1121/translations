<?php

namespace App\Http\Resources;

use App\Models\TranslationKey;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TranslationKeyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'description' => $this->description,
            'translations' => $this->whenLoaded(
                'translations',
                fn () => $this->translations
                    ->mapWithKeys(fn ($translation) => [$translation->language->code => $translation->content])
            ),
            'tags' => $this->whenLoaded('tags', fn () => $this->tags->pluck('name')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
