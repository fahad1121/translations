<?php

namespace App\Services\Contracts;

use App\Models\TranslationKey;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface TranslationServiceInterface
{
    public function search(array $filters, int $perPage = 25): CursorPaginator;

    public function find(string $key): ?TranslationKey;

    public function create(array $data): TranslationKey;

    public function update(TranslationKey $translationKey, array $data): TranslationKey;

    public function delete(TranslationKey $translationKey): void;
}
