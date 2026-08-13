<?php

namespace Tests\Feature\Api;

use App\Models\Language;
use App\Models\Tag;
use App\Models\TranslationKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TranslationExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_is_publicly_accessible_without_a_token(): void
    {
        Language::factory()->create(['code' => 'en']);

        $this->getJson('/api/export/en')->assertOk();
    }

    public function test_export_returns_a_flat_key_content_map_for_the_locale(): void
    {
        $en = Language::factory()->create(['code' => 'en']);
        $fr = Language::factory()->create(['code' => 'fr']);

        $key = TranslationKey::factory()->create(['key' => 'auth.login.title']);
        $key->translations()->create(['language_id' => $en->id, 'content' => 'Login']);
        $key->translations()->create(['language_id' => $fr->id, 'content' => 'Connexion']);

        $response = $this->getJson('/api/export/en');

        $response->assertOk()->assertExactJson(['auth.login.title' => 'Login']);
    }

    public function test_export_can_be_narrowed_by_tags(): void
    {
        $en = Language::factory()->create(['code' => 'en']);
        $webTag = Tag::factory()->create(['name' => 'web']);

        $webKey = TranslationKey::factory()->create(['key' => 'web.only']);
        $webKey->translations()->create(['language_id' => $en->id, 'content' => 'Web value']);
        $webKey->tags()->attach($webTag);

        $otherKey = TranslationKey::factory()->create(['key' => 'other.key']);
        $otherKey->translations()->create(['language_id' => $en->id, 'content' => 'Other value']);

        $response = $this->getJson('/api/export/en?tags=web');

        $response->assertOk()->assertExactJson(['web.only' => 'Web value']);
    }

    public function test_export_404s_for_an_unknown_locale(): void
    {
        $this->getJson('/api/export/xx')->assertNotFound();
    }

    public function test_export_sends_cache_headers_for_cdn_friendly_caching(): void
    {
        Language::factory()->create(['code' => 'en']);

        $response = $this->getJson('/api/export/en');

        $response->assertHeader('ETag')
            ->assertHeader('Cache-Control', 'max-age=60, public');
    }

    public function test_export_reflects_updates_immediately_even_though_it_is_cached(): void
    {
        $en = Language::factory()->create(['code' => 'en']);
        $key = TranslationKey::factory()->create(['key' => 'auth.login.title']);
        $key->translations()->create(['language_id' => $en->id, 'content' => 'Login']);

        // Warm the cache.
        $this->getJson('/api/export/en')->assertExactJson(['auth.login.title' => 'Login']);

        Sanctum::actingAs(User::factory()->create());
        $this->putJson("/api/translations/{$key->key}", [
            'translations' => ['en' => 'Sign in'],
        ])->assertOk();

        // The previously-warmed cache entry must not be served stale.
        $this->getJson('/api/export/en')->assertExactJson(['auth.login.title' => 'Sign in']);
    }

    public function test_export_reflects_deletions_immediately(): void
    {
        $en = Language::factory()->create(['code' => 'en']);
        $key = TranslationKey::factory()->create(['key' => 'auth.login.title']);
        $key->translations()->create(['language_id' => $en->id, 'content' => 'Login']);

        $this->getJson('/api/export/en')->assertExactJson(['auth.login.title' => 'Login']);

        Sanctum::actingAs(User::factory()->create());
        $this->deleteJson("/api/translations/{$key->key}")->assertNoContent();

        $this->getJson('/api/export/en')->assertExactJson([]);
    }
}
