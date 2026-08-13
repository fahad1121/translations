<?php

namespace App\Services;

use App\Models\TranslationKey;
use App\Repositories\Contracts\TranslationRepositoryInterface;
use App\Services\Contracts\TranslationServiceInterface;
use Illuminate\Contracts\Pagination\CursorPaginator;

class TranslationService implements TranslationServiceInterface
{
    public function __construct(
        private readonly TranslationRepositoryInterface $repository,
        private readonly TranslationCacheManager $cache,
    ) {}

    public function search(array $filters, int $perPage = 25): CursorPaginator
    {
        return $this->repository->search($filters, $perPage);
    }

    public function find(string $key): ?TranslationKey
    {
        return $this->repository->findByKey($key);
    }

    public function create(array $data): TranslationKey
    {
        $translationKey = $this->repository->create($data);

        $this->cache->bumpVersion();

        return $translationKey;
    }

    public function update(TranslationKey $translationKey, array $data): TranslationKey
    {
        $translationKey = $this->repository->update($translationKey, $data);

        $this->cache->bumpVersion();

        return $translationKey;
    }

    public function delete(TranslationKey $translationKey): void
    {
        $this->repository->delete($translationKey);

        $this->cache->bumpVersion();
    }
}
