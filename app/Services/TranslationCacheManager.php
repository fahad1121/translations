<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class TranslationCacheManager
{
    private const VERSION_KEY = 'translations:export:version';

    public function currentVersion(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }

    public function bumpVersion(): void
    {
        Cache::add(self::VERSION_KEY, 1);
        Cache::increment(self::VERSION_KEY);
    }

    public function exportCacheKey(string $localeCode, array $tags = []): string
    {
        sort($tags);
        $tagSuffix = $tags === [] ? 'all' : md5(implode(',', $tags));

        return sprintf('translations:export:%s:%s:v%d', $localeCode, $tagSuffix, $this->currentVersion());
    }
}
