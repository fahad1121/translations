<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Exercises the endpoints the spec puts explicit SLAs on against a
 * multi-thousand-row dataset, seeded directly with the query builder (not
 * factories/Eloquent) so building the fixture itself doesn't dominate the
 * test run.
 *
 * The literal 100k+ row / <200ms / <500ms scenario from the spec was
 * measured by hand against MySQL with `php artisan translations:seed
 * --keys=25000` (documented in the README's Performance section); this
 * test keeps a smaller, CI-friendly dataset on SQLite so it stays fast and
 * deterministic while still asserting the same budgets with headroom for
 * slower CI hardware.
 */
class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    private const KEY_COUNT = 5000;

    private const LANGUAGE_CODES = ['en', 'fr', 'es'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedLargeDataset();
    }

    public function test_export_responds_within_budget(): void
    {
        $start = microtime(true);

        $response = $this->getJson('/api/export/en');

        $elapsedMs = (microtime(true) - $start) * 1000;

        $response->assertOk();
        $this->assertCount(self::KEY_COUNT, $response->json());
        $this->assertLessThan(500, $elapsedMs, "Export took {$elapsedMs}ms, budget is 500ms.");
    }

    public function test_search_responds_within_budget(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $start = microtime(true);

        $response = $this->getJson('/api/translations?key=field_1&per_page=25');

        $elapsedMs = (microtime(true) - $start) * 1000;

        $response->assertOk();
        $this->assertLessThan(200, $elapsedMs, "Search took {$elapsedMs}ms, budget is 200ms.");
    }

    public function test_show_by_key_responds_within_budget(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $start = microtime(true);

        $response = $this->getJson('/api/translations/key.0');

        $elapsedMs = (microtime(true) - $start) * 1000;

        $response->assertOk();
        $this->assertLessThan(200, $elapsedMs, "Show took {$elapsedMs}ms, budget is 200ms.");
    }

    private function seedLargeDataset(): void
    {
        $now = now();

        $languageIds = [];
        foreach (self::LANGUAGE_CODES as $code) {
            $languageIds[] = DB::table('languages')->insertGetId([
                'code' => $code, 'name' => $code, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $keyRows = [];
        for ($i = 0; $i < self::KEY_COUNT; $i++) {
            $keyRows[] = ['key' => "key.{$i}", 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('translation_keys')->insert($keyRows);

        $keyIds = DB::table('translation_keys')->orderBy('id')->pluck('id');

        foreach ($keyIds->chunk(500) as $chunk) {
            $translationRows = [];
            foreach ($chunk as $keyId) {
                foreach ($languageIds as $languageId) {
                    $translationRows[] = [
                        'translation_key_id' => $keyId,
                        'language_id' => $languageId,
                        'content' => "content for key {$keyId}",
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            DB::table('translations')->insert($translationRows);
        }
    }
}
