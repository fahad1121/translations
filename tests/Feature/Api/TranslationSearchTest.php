<?php

namespace Tests\Feature\Api;

use App\Models\Language;
use App\Models\Tag;
use App\Models\TranslationKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TranslationSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_it_filters_by_key_fragment(): void
    {
        TranslationKey::factory()->create(['key' => 'auth.login.title']);
        TranslationKey::factory()->create(['key' => 'nav.home.label']);

        $response = $this->getJson('/api/translations?key=login');

        $response->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.key', 'auth.login.title');
    }

    public function test_it_filters_by_content_fragment(): void
    {
        $en = Language::factory()->create(['code' => 'en']);

        $match = TranslationKey::factory()->create(['key' => 'a']);
        $match->translations()->create(['language_id' => $en->id, 'content' => 'A very unique zephyr string']);

        $noMatch = TranslationKey::factory()->create(['key' => 'b']);
        $noMatch->translations()->create(['language_id' => $en->id, 'content' => 'Something else entirely']);

        $response = $this->getJson('/api/translations?content=zephyr');

        $response->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.key', 'a');
    }

    public function test_it_filters_by_tags_requiring_all_given_tags(): void
    {
        $webTag = Tag::factory()->create(['name' => 'web']);
        $mobileTag = Tag::factory()->create(['name' => 'mobile']);

        $both = TranslationKey::factory()->create(['key' => 'both']);
        $both->tags()->attach([$webTag->id, $mobileTag->id]);

        $webOnly = TranslationKey::factory()->create(['key' => 'web-only']);
        $webOnly->tags()->attach([$webTag->id]);

        $response = $this->getJson('/api/translations?tags=web,mobile');

        $response->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.key', 'both');
    }

    public function test_it_filters_by_locale(): void
    {
        $en = Language::factory()->create(['code' => 'en']);
        $fr = Language::factory()->create(['code' => 'fr']);

        $withFr = TranslationKey::factory()->create(['key' => 'has-fr']);
        $withFr->translations()->create(['language_id' => $fr->id, 'content' => 'Bonjour']);

        $withoutFr = TranslationKey::factory()->create(['key' => 'no-fr']);
        $withoutFr->translations()->create(['language_id' => $en->id, 'content' => 'Hello']);

        $response = $this->getJson('/api/translations?locale=fr');

        $response->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.key', 'has-fr');
    }

    public function test_results_are_cursor_paginated(): void
    {
        TranslationKey::factory()->count(5)->create();

        $firstPage = $this->getJson('/api/translations?per_page=2');

        $firstPage->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.has_more_pages', true);

        $cursor = $firstPage->json('meta.next_cursor');
        $this->assertNotNull($cursor);

        $secondPage = $this->getJson('/api/translations?per_page=2&cursor='.$cursor);
        $secondPage->assertOk()->assertJsonCount(2, 'data');

        $this->assertNotSame($firstPage->json('data.0.id'), $secondPage->json('data.0.id'));
    }

    public function test_per_page_is_capped(): void
    {
        $this->getJson('/api/translations?per_page=1000')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }
}
