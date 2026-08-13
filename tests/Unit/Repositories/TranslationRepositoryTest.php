<?php

namespace Tests\Unit\Repositories;

use App\Models\Language;
use App\Models\Tag;
use App\Models\TranslationKey;
use App\Repositories\Eloquent\LanguageRepository;
use App\Repositories\Eloquent\TagRepository;
use App\Repositories\Eloquent\TranslationRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private TranslationRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new TranslationRepository(new LanguageRepository, new TagRepository);
    }

    public function test_create_persists_key_translations_and_tags_in_one_call(): void
    {
        Language::factory()->create(['code' => 'en']);
        Language::factory()->create(['code' => 'fr']);

        $translationKey = $this->repository->create([
            'key' => 'auth.login.title',
            'description' => 'Login title',
            'translations' => ['en' => 'Login', 'fr' => 'Connexion'],
            'tags' => ['web', 'mobile'],
        ]);

        $this->assertSame('auth.login.title', $translationKey->key);
        $this->assertCount(2, $translationKey->translations);
        $this->assertCount(2, $translationKey->tags);
        $this->assertDatabaseCount('tags', 2);
    }

    public function test_update_only_touches_fields_that_were_provided(): void
    {
        Language::factory()->create(['code' => 'en']);
        $translationKey = $this->repository->create([
            'key' => 'nav.home',
            'description' => 'original',
            'translations' => ['en' => 'Home'],
        ]);

        $updated = $this->repository->update($translationKey, ['description' => 'updated']);

        $this->assertSame('updated', $updated->description);
        $this->assertSame('Home', $updated->translations->first()->content);
    }

    public function test_update_replaces_tags_rather_than_merging(): void
    {
        Tag::factory()->create(['name' => 'old']);
        $translationKey = TranslationKey::factory()->create();
        $translationKey->tags()->attach(Tag::where('name', 'old')->first());

        $updated = $this->repository->update($translationKey, ['tags' => ['new']]);

        $this->assertSame(['new'], $updated->tags->pluck('name')->all());
    }

    public function test_delete_cascades_translations_and_tag_links(): void
    {
        Language::factory()->create(['code' => 'en']);
        $translationKey = $this->repository->create([
            'key' => 'to.delete',
            'translations' => ['en' => 'bye'],
            'tags' => ['web'],
        ]);

        $this->repository->delete($translationKey);

        $this->assertDatabaseMissing('translation_keys', ['id' => $translationKey->id]);
        $this->assertDatabaseMissing('translations', ['translation_key_id' => $translationKey->id]);
        $this->assertDatabaseMissing('tag_translation_key', ['translation_key_id' => $translationKey->id]);
    }

    public function test_export_for_locale_returns_a_flat_key_content_map(): void
    {
        $en = Language::factory()->create(['code' => 'en']);
        $fr = Language::factory()->create(['code' => 'fr']);

        $key = TranslationKey::factory()->create(['key' => 'a.b']);
        $key->translations()->create(['language_id' => $en->id, 'content' => 'English']);
        $key->translations()->create(['language_id' => $fr->id, 'content' => 'French']);

        $export = $this->repository->exportForLocale('en');

        $this->assertSame(['a.b' => 'English'], $export);
    }

    public function test_export_for_locale_can_be_narrowed_to_keys_with_every_given_tag(): void
    {
        $en = Language::factory()->create(['code' => 'en']);
        $web = Tag::factory()->create(['name' => 'web']);
        $mobile = Tag::factory()->create(['name' => 'mobile']);

        $bothTags = TranslationKey::factory()->create(['key' => 'both']);
        $bothTags->translations()->create(['language_id' => $en->id, 'content' => 'both']);
        $bothTags->tags()->attach([$web->id, $mobile->id]);

        $webOnly = TranslationKey::factory()->create(['key' => 'web-only']);
        $webOnly->translations()->create(['language_id' => $en->id, 'content' => 'web only']);
        $webOnly->tags()->attach([$web->id]);

        $export = $this->repository->exportForLocale('en', ['web', 'mobile']);

        $this->assertSame(['both' => 'both'], $export);
    }

    public function test_locale_codes_for_key_lists_every_locale_the_key_has_content_for(): void
    {
        $en = Language::factory()->create(['code' => 'en']);
        $fr = Language::factory()->create(['code' => 'fr']);

        $key = TranslationKey::factory()->create();
        $key->translations()->create(['language_id' => $en->id, 'content' => 'x']);
        $key->translations()->create(['language_id' => $fr->id, 'content' => 'y']);

        $this->assertEqualsCanonicalizing(['en', 'fr'], $this->repository->localeCodesForKey($key));
    }
}
