<?php

namespace App\Console\Commands;

use App\Repositories\Eloquent\LanguageRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SeedTranslationsCommand extends Command
{
    protected $signature = 'translations:seed
        {--keys=25000 : Number of translation keys to create}
        {--languages=5 : Number of languages to seed (from a fixed pool)}
        {--tags=8 : Number of tags to seed (from a fixed pool)}
        {--chunk=1000 : Rows per batch insert}
        {--truncate : Truncate translations tables before seeding}';

    protected $description = 'Bulk-seed translation keys/translations for scalability testing (100k+ rows)';

    private const LANGUAGE_POOL = [
        ['code' => 'en', 'name' => 'English'],
        ['code' => 'fr', 'name' => 'French'],
        ['code' => 'es', 'name' => 'Spanish'],
        ['code' => 'de', 'name' => 'German'],
        ['code' => 'it', 'name' => 'Italian'],
        ['code' => 'pt', 'name' => 'Portuguese'],
        ['code' => 'nl', 'name' => 'Dutch'],
        ['code' => 'ja', 'name' => 'Japanese'],
        ['code' => 'zh', 'name' => 'Chinese'],
        ['code' => 'ar', 'name' => 'Arabic'],
    ];

    /** @var array<int, string> */
    private const TAG_POOL = [
        'web', 'mobile', 'desktop', 'backend', 'email', 'ios', 'android', 'api', 'admin', 'marketing',
    ];

    /** @var array<int, string> */
    private const KEY_NAMESPACES = [
        'auth', 'nav', 'dashboard', 'settings', 'billing', 'profile', 'errors', 'notifications', 'onboarding', 'checkout',
    ];

    public function handle(): int
    {
        $keyCount = max(1, (int) $this->option('keys'));
        $languageCount = min(count(self::LANGUAGE_POOL), max(1, (int) $this->option('languages')));
        $tagCount = min(count(self::TAG_POOL), max(0, (int) $this->option('tags')));
        $chunkSize = max(100, (int) $this->option('chunk'));

        if ($this->option('truncate')) {
            $this->truncateExisting();
        }

        $languages = $this->seedLanguages($languageCount);
        $tags = $this->seedTags($tagCount);

        $this->info(sprintf(
            'Seeding %d keys x %d languages = %d translation rows (chunk size %d)...',
            $keyCount,
            $languages->count(),
            $keyCount * $languages->count(),
            $chunkSize
        ));

        $bar = $this->output->createProgressBar($keyCount);
        $bar->start();

        $tagIds = $tags->pluck('id')->all();
        $languageIds = $languages->pluck('id')->all();
        $now = now();
        $created = 0;

        $sequenceOffset = (int) DB::table('translation_keys')->count();

        while ($created < $keyCount) {
            $batchSize = min($chunkSize, $keyCount - $created);

            DB::transaction(function () use ($batchSize, $created, $sequenceOffset, $languageIds, $tagIds, $now) {
                $keyRows = [];
                for ($i = 0; $i < $batchSize; $i++) {
                    $sequence = $sequenceOffset + $created + $i;
                    $keyRows[] = [
                        'key' => $this->generateKey($sequence),
                        'description' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                DB::table('translation_keys')->insert($keyRows);

                $firstId = (int) DB::table('translation_keys')->where('key', $keyRows[0]['key'])->value('id');

                $translationRows = [];
                $pivotRows = [];

                for ($i = 0; $i < $batchSize; $i++) {
                    $translationKeyId = $firstId + $i;

                    foreach ($languageIds as $languageId) {
                        $translationRows[] = [
                            'translation_key_id' => $translationKeyId,
                            'language_id' => $languageId,
                            'content' => $this->generateContent($translationKeyId, $languageId),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    foreach ($this->randomTagIds($tagIds) as $tagId) {
                        $pivotRows[] = [
                            'translation_key_id' => $translationKeyId,
                            'tag_id' => $tagId,
                        ];
                    }
                }

                if ($translationRows !== []) {
                    DB::table('translations')->insert($translationRows);
                }

                if ($pivotRows !== []) {
                    DB::table('tag_translation_key')->insert($pivotRows);
                }
            });

            $created += $batchSize;
            $bar->advance($batchSize);
        }

        $bar->finish();
        $this->newLine(2);
        $this->info('Done.');
        $this->table(
            ['Table', 'Rows'],
            [
                ['languages', DB::table('languages')->count()],
                ['tags', DB::table('tags')->count()],
                ['translation_keys', DB::table('translation_keys')->count()],
                ['translations', DB::table('translations')->count()],
                ['tag_translation_key', DB::table('tag_translation_key')->count()],
            ]
        );

        return self::SUCCESS;
    }

    private function truncateExisting(): void
    {
        $this->warn('Truncating tag_translation_key, translations and translation_keys...');
        Schema::disableForeignKeyConstraints();
        DB::table('tag_translation_key')->truncate();
        DB::table('translations')->truncate();
        DB::table('translation_keys')->truncate();
        Schema::enableForeignKeyConstraints();
    }

    /**
     * @return Collection<int, object>
     */
    private function seedLanguages(int $count): Collection
    {
        foreach (array_slice(self::LANGUAGE_POOL, 0, $count) as $language) {
            DB::table('languages')->updateOrInsert(
                ['code' => $language['code']],
                ['name' => $language['name'], 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        Cache::forget(LanguageRepository::CACHE_KEY);

        return DB::table('languages')->whereIn(
            'code',
            array_column(array_slice(self::LANGUAGE_POOL, 0, $count), 'code')
        )->get();
    }

    /**
     * @return Collection<int, object>
     */
    private function seedTags(int $count): Collection
    {
        foreach (array_slice(self::TAG_POOL, 0, $count) as $tagName) {
            DB::table('tags')->updateOrInsert(
                ['name' => $tagName],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }

        return DB::table('tags')->whereIn('name', array_slice(self::TAG_POOL, 0, $count))->get();
    }

    private function generateKey(int $sequence): string
    {
        $namespace = self::KEY_NAMESPACES[$sequence % count(self::KEY_NAMESPACES)];
        $section = $sequence % 500;

        return sprintf('%s.field_%d.label_%d', $namespace, $section, $sequence);
    }

    /** @var array<int, string> */
    private const CONTENT_TEMPLATES = [
        'Welcome back, please %s to continue',
        'Your %s could not be processed right now',
        'Click here to update your %s',
        'This action will permanently remove the %s',
        '%s saved successfully',
        'We could not find the requested %s',
        'Enter a valid %s to proceed',
        'Your %s has expired, please renew it',
        'A new %s is available for download',
        '%s settings have been updated',
        'Please confirm you want to cancel this %s',
        'The %s was sent to your registered address',
    ];

    /** @var array<int, string> */
    private const CONTENT_NOUNS = [
        'account', 'password', 'order', 'subscription', 'invoice', 'profile', 'document', 'session', 'payment', 'report',
    ];

    private function generateContent(int $translationKeyId, int $languageId): string
    {
        $template = self::CONTENT_TEMPLATES[$translationKeyId % count(self::CONTENT_TEMPLATES)];
        $noun = self::CONTENT_NOUNS[($translationKeyId + $languageId) % count(self::CONTENT_NOUNS)];

        return sprintf($template, $noun);
    }

    /**
     * @param  array<int, int>  $tagIds
     * @return array<int, int>
     */
    private function randomTagIds(array $tagIds): array
    {
        if ($tagIds === []) {
            return [];
        }

        $count = random_int(1, min(3, count($tagIds)));
        $keys = array_rand($tagIds, $count);

        return is_array($keys)
            ? array_map(fn ($k) => $tagIds[$k], $keys)
            : [$tagIds[$keys]];
    }
}
