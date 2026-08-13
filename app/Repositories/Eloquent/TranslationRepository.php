<?php

namespace App\Repositories\Eloquent;

use App\Models\Language;
use App\Models\Translation;
use App\Models\TranslationKey;
use App\Repositories\Contracts\LanguageRepositoryInterface;
use App\Repositories\Contracts\TagRepositoryInterface;
use App\Repositories\Contracts\TranslationRepositoryInterface;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;

class TranslationRepository implements TranslationRepositoryInterface
{
    public function __construct(
        private readonly LanguageRepositoryInterface $languages,
        private readonly TagRepositoryInterface $tags,
    ) {}

    public function search(array $filters, int $perPage = 25): CursorPaginator
    {
        $query = TranslationKey::query()->with(['translations.language', 'tags']);

        if (! empty($filters['key'])) {
            $query->keyLike($filters['key']);
        }

        if (! empty($filters['content'])) {
            $query->contentLike($filters['content']);
        }

        if (! empty($filters['tags'])) {
            $query->withAllTags($filters['tags']);
        }

        if (! empty($filters['locale'])) {
            $query->whereHas(
                'translations.language',
                fn ($q) => $q->where('code', $filters['locale'])
            );
        }

        return $query->orderBy('id')->cursorPaginate($perPage);
    }

    public function findByKey(string $key): ?TranslationKey
    {
        return TranslationKey::query()
            ->with(['translations.language', 'tags'])
            ->where('key', $key)
            ->first();
    }

    public function create(array $data): TranslationKey
    {
        return DB::transaction(function () use ($data) {
            $translationKey = TranslationKey::create([
                'key' => $data['key'],
                'description' => $data['description'] ?? null,
            ]);

            $this->syncTranslations($translationKey, $data['translations'] ?? []);
            $this->syncTags($translationKey, $data['tags'] ?? []);

            return $translationKey->load(['translations.language', 'tags']);
        });
    }

    public function update(TranslationKey $translationKey, array $data): TranslationKey
    {
        return DB::transaction(function () use ($translationKey, $data) {
            if (array_key_exists('description', $data)) {
                $translationKey->update(['description' => $data['description']]);
            }

            if (array_key_exists('translations', $data)) {
                $this->syncTranslations($translationKey, $data['translations']);
            }

            if (array_key_exists('tags', $data)) {
                $this->syncTags($translationKey, $data['tags']);
            }

            return $translationKey->load(['translations.language', 'tags']);
        });
    }

    public function delete(TranslationKey $translationKey): void
    {
        $translationKey->delete();
    }

    public function exportForLocale(string $localeCode, array $tags = []): array
    {
        $query = DB::table('translations')
            ->join('translation_keys', 'translation_keys.id', '=', 'translations.translation_key_id')
            ->join('languages', 'languages.id', '=', 'translations.language_id')
            ->where('languages.code', $localeCode)
            ->select('translation_keys.key as key', 'translations.content as content');

        if ($tags !== []) {
            $query->whereIn('translation_keys.id', function ($sub) use ($tags) {
                $sub->select('tag_translation_key.translation_key_id')
                    ->from('tag_translation_key')
                    ->join('tags', 'tags.id', '=', 'tag_translation_key.tag_id')
                    ->whereIn('tags.name', $tags)
                    ->groupBy('tag_translation_key.translation_key_id')
                    ->havingRaw('COUNT(DISTINCT tags.name) = ?', [count($tags)]);
            });
        }

        $export = [];

        foreach ($query->orderBy('translation_keys.key')->cursor() as $row) {
            $export[$row->key] = $row->content;
        }

        return $export;
    }

    public function localeCodesForKey(TranslationKey $translationKey): array
    {
        return Translation::query()
            ->join('languages', 'languages.id', '=', 'translations.language_id')
            ->where('translations.translation_key_id', $translationKey->id)
            ->pluck('languages.code')
            ->all();
    }

    private function syncTranslations(TranslationKey $translationKey, array $translations): void
    {
        foreach ($translations as $localeCode => $content) {
            $language = $this->languages->findByCode($localeCode);

            if (! $language instanceof Language) {
                // Guarded upstream by validation; defensive fallback only.
                continue;
            }

            Translation::query()->updateOrCreate(
                [
                    'translation_key_id' => $translationKey->id,
                    'language_id' => $language->id,
                ],
                ['content' => $content]
            );
        }
    }

    private function syncTags(TranslationKey $translationKey, array $tagNames): void
    {
        $tags = $this->tags->findOrCreateMany($tagNames);

        $translationKey->tags()->sync($tags->pluck('id'));
    }
}
