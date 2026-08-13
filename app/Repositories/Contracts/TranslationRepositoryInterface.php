<?php

namespace App\Repositories\Contracts;

use App\Models\TranslationKey;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface TranslationRepositoryInterface
{

    public function search(array $filters, int $perPage = 25): CursorPaginator;

    public function findByKey(string $key): ?TranslationKey;

    public function create(array $data): TranslationKey;

    public function update(TranslationKey $translationKey, array $data): TranslationKey;

    public function delete(TranslationKey $translationKey): void;

    public function exportForLocale(string $localeCode, array $tags = []): array;

    public function localeCodesForKey(TranslationKey $translationKey): array;
}
