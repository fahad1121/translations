<?php

namespace Tests\Feature\Api;

use App\Models\Language;
use App\Models\Tag;
use App\Models\TranslationKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TranslationCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());

        Language::factory()->create(['code' => 'en', 'name' => 'English']);
        Language::factory()->create(['code' => 'fr', 'name' => 'French']);
    }

    public function test_it_creates_a_translation_key_with_translations_and_tags(): void
    {
        $payload = [
            'key' => 'auth.login.title',
            'description' => 'Login page title',
            'translations' => ['en' => 'Login', 'fr' => 'Connexion'],
            'tags' => ['web', 'mobile'],
        ];

        $response = $this->postJson('/api/translations', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.key', 'auth.login.title')
            ->assertJsonPath('data.translations.en', 'Login')
            ->assertJsonPath('data.translations.fr', 'Connexion')
            ->assertJsonCount(2, 'data.tags');

        $this->assertDatabaseHas('translation_keys', ['key' => 'auth.login.title']);
        $this->assertDatabaseCount('translations', 2);
        $this->assertDatabaseCount('tags', 2);
    }

    public function test_key_is_required_and_must_be_unique(): void
    {
        TranslationKey::factory()->create(['key' => 'duplicate.key']);

        $this->postJson('/api/translations', [
            'key' => 'duplicate.key',
            'translations' => ['en' => 'x'],
        ])->assertUnprocessable()->assertJsonValidationErrors('key');

        $this->postJson('/api/translations', [
            'translations' => ['en' => 'x'],
        ])->assertUnprocessable()->assertJsonValidationErrors('key');
    }

    public function test_at_least_one_translation_is_required(): void
    {
        $this->postJson('/api/translations', ['key' => 'no.translations'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('translations');
    }

    public function test_translations_must_use_a_registered_locale(): void
    {
        $this->postJson('/api/translations', [
            'key' => 'bad.locale',
            'translations' => ['xx' => 'unknown locale'],
        ])->assertUnprocessable()->assertJsonValidationErrors('translations.xx');
    }

    public function test_it_shows_a_single_translation_key_by_key(): void
    {
        $translationKey = TranslationKey::factory()->create(['key' => 'nav.home']);

        $this->getJson('/api/translations/nav.home')
            ->assertOk()
            ->assertJsonPath('data.id', $translationKey->id);
    }

    public function test_it_returns_404_for_an_unknown_key(): void
    {
        $this->getJson('/api/translations/does.not.exist')->assertNotFound();
    }

    public function test_update_rejects_an_unregistered_locale(): void
    {
        $translationKey = TranslationKey::factory()->create();

        $this->putJson("/api/translations/{$translationKey->key}", [
            'translations' => ['xx' => 'unknown locale'],
        ])->assertUnprocessable()->assertJsonValidationErrors('translations.xx');
    }

    public function test_it_updates_translation_content_without_touching_the_key(): void
    {
        $translationKey = TranslationKey::factory()->create(['key' => 'auth.login.title']);

        $this->postJson('/api/translations', [
            'key' => 'temp.key',
            'translations' => ['en' => 'placeholder'],
        ]);

        $response = $this->putJson("/api/translations/{$translationKey->key}", [
            'translations' => ['en' => 'Sign in'],
            'description' => 'Updated description',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.key', 'auth.login.title')
            ->assertJsonPath('data.translations.en', 'Sign in')
            ->assertJsonPath('data.description', 'Updated description');
    }

    public function test_it_replaces_tags_on_update_rather_than_appending(): void
    {
        $translationKey = TranslationKey::factory()->create();
        Tag::factory()->create(['name' => 'old-tag']);
        $translationKey->tags()->attach(Tag::where('name', 'old-tag')->first());

        $response = $this->putJson("/api/translations/{$translationKey->key}", [
            'tags' => ['new-tag'],
        ]);

        $response->assertOk()->assertJson(['data' => ['tags' => ['new-tag']]]);
    }

    public function test_it_deletes_a_translation_key_and_cascades(): void
    {
        $translationKey = TranslationKey::factory()->create();
        $translationKey->translations()->create([
            'language_id' => Language::where('code', 'en')->first()->id,
            'content' => 'Bye',
        ]);

        $this->deleteJson("/api/translations/{$translationKey->key}")->assertNoContent();

        $this->assertDatabaseMissing('translation_keys', ['id' => $translationKey->id]);
        $this->assertDatabaseMissing('translations', ['translation_key_id' => $translationKey->id]);
    }

    public function test_deleting_an_unknown_key_returns_404(): void
    {
        $this->deleteJson('/api/translations/does.not.exist')->assertNotFound();
    }
}
