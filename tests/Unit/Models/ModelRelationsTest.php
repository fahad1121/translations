<?php

namespace Tests\Unit\Models;

use App\Models\Language;
use App\Models\Tag;
use App\Models\TranslationKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_has_many_translations(): void
    {
        $language = Language::factory()->create();
        $key = TranslationKey::factory()->create();
        $key->translations()->create(['language_id' => $language->id, 'content' => 'x']);

        $this->assertCount(1, $language->translations);
        $this->assertSame('x', $language->translations->first()->content);
    }

    public function test_tag_belongs_to_many_translation_keys(): void
    {
        $tag = Tag::factory()->create();
        $key = TranslationKey::factory()->create();
        $key->tags()->attach($tag);

        $this->assertCount(1, $tag->translationKeys);
        $this->assertTrue($tag->translationKeys->first()->is($key));
    }

    public function test_translation_belongs_to_its_key_and_language(): void
    {
        $language = Language::factory()->create();
        $key = TranslationKey::factory()->create();
        $translation = $key->translations()->create(['language_id' => $language->id, 'content' => 'x']);

        $this->assertTrue($translation->translationKey->is($key));
        $this->assertTrue($translation->language->is($language));
    }
}
