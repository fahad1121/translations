<?php

namespace App\Repositories\Eloquent;

use App\Models\Language;
use App\Repositories\Contracts\LanguageRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class LanguageRepository implements LanguageRepositoryInterface
{

    public const CACHE_KEY = 'languages:all';

    public function all(): Collection
    {
        $rows = Cache::rememberForever(
            self::CACHE_KEY,
            fn () => Language::query()->orderBy('code')->get()->toArray()
        );

        return Language::hydrate($rows);
    }

    public function findByCode(string $code): ?Language
    {
        return $this->all()->firstWhere('code', $code);
    }

    public function create(array $data): Language
    {
        $language = Language::create($data);

        Cache::forget(self::CACHE_KEY);

        return $language;
    }
}
