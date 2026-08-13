<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeedTranslationsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_languages_tags_keys_and_translations(): void
    {
        $this->artisan('translations:seed', [
            '--keys' => 50,
            '--languages' => 2,
            '--tags' => 3,
            '--chunk' => 20,
        ])->assertSuccessful();

        $this->assertSame(2, DB::table('languages')->count());
        $this->assertSame(3, DB::table('tags')->count());
        $this->assertSame(50, DB::table('translation_keys')->count());
        $this->assertSame(100, DB::table('translations')->count());
        $this->assertGreaterThan(0, DB::table('tag_translation_key')->count());
    }

    public function test_it_is_idempotent_for_languages_and_tags_when_run_twice(): void
    {
        $this->artisan('translations:seed', ['--keys' => 10, '--languages' => 2, '--tags' => 2])->assertSuccessful();
        $this->artisan('translations:seed', ['--keys' => 10, '--languages' => 2, '--tags' => 2])->assertSuccessful();

        // Languages/tags are upserted by unique code/name, so a second run
        // must not create duplicates even though keys are appended.
        $this->assertSame(2, DB::table('languages')->count());
        $this->assertSame(2, DB::table('tags')->count());
    }

    public function test_truncate_option_clears_existing_translation_data_first(): void
    {
        $this->artisan('translations:seed', ['--keys' => 10, '--languages' => 1, '--tags' => 1])->assertSuccessful();
        $this->assertSame(10, DB::table('translation_keys')->count());

        $this->artisan('translations:seed', [
            '--keys' => 5,
            '--languages' => 1,
            '--tags' => 1,
            '--truncate' => true,
        ])->assertSuccessful();

        $this->assertSame(5, DB::table('translation_keys')->count());
    }
}
