<?php

namespace Tests\Unit\Services;

use App\Services\TranslationCacheManager;
use Tests\TestCase;

class TranslationCacheManagerTest extends TestCase
{
    public function test_version_starts_at_one(): void
    {
        $manager = new TranslationCacheManager;

        $this->assertSame(1, $manager->currentVersion());
    }

    public function test_bump_version_increments_on_every_call(): void
    {
        $manager = new TranslationCacheManager;

        $manager->bumpVersion();
        $this->assertSame(2, $manager->currentVersion());

        $manager->bumpVersion();
        $this->assertSame(3, $manager->currentVersion());
    }

    public function test_export_cache_key_changes_when_the_version_bumps(): void
    {
        $manager = new TranslationCacheManager;

        $before = $manager->exportCacheKey('en');
        $manager->bumpVersion();
        $after = $manager->exportCacheKey('en');

        $this->assertNotSame($before, $after);
    }

    public function test_export_cache_key_is_stable_for_the_same_locale_and_tags(): void
    {
        $manager = new TranslationCacheManager;

        $this->assertSame(
            $manager->exportCacheKey('en', ['web', 'mobile']),
            $manager->exportCacheKey('en', ['mobile', 'web']),
        );
    }

    public function test_export_cache_key_differs_per_locale(): void
    {
        $manager = new TranslationCacheManager;

        $this->assertNotSame(
            $manager->exportCacheKey('en'),
            $manager->exportCacheKey('fr'),
        );
    }

    public function test_export_cache_key_differs_per_tag_set(): void
    {
        $manager = new TranslationCacheManager;

        $this->assertNotSame(
            $manager->exportCacheKey('en', ['web']),
            $manager->exportCacheKey('en', ['mobile']),
        );
    }
}
