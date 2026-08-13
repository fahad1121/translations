<?php

namespace App\Services;

use App\Repositories\Contracts\TranslationRepositoryInterface;
use App\Services\Contracts\TranslationExportServiceInterface;
use Illuminate\Support\Facades\Cache;

class TranslationExportService implements TranslationExportServiceInterface
{
    private const TTL_SECONDS = 21600; // 6 hours

    public function __construct(
        private readonly TranslationRepositoryInterface $repository,
        private readonly TranslationCacheManager $cache,
    ) {}

    public function export(string $localeCode, array $tags = []): array
    {
        $cacheKey = $this->cache->exportCacheKey($localeCode, $tags);

        return Cache::remember(
            $cacheKey,
            self::TTL_SECONDS,
            fn () => $this->repository->exportForLocale($localeCode, $tags)
        );
    }
}
