<?php

namespace Tests\Feature\Api;

use App\Models\Language;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_it_lists_languages(): void
    {
        Language::factory()->create(['code' => 'en', 'name' => 'English']);
        Language::factory()->create(['code' => 'fr', 'name' => 'French']);

        $this->getJson('/api/languages')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_it_creates_a_language(): void
    {
        $response = $this->postJson('/api/languages', ['code' => 'de', 'name' => 'German']);

        $response->assertCreated()->assertJsonPath('data.code', 'de');

        $this->assertDatabaseHas('languages', ['code' => 'de', 'name' => 'German']);
    }

    public function test_it_rejects_a_duplicate_language_code(): void
    {
        Language::factory()->create(['code' => 'en']);

        $this->postJson('/api/languages', ['code' => 'en', 'name' => 'English (again)'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    }

    public function test_code_and_name_are_required(): void
    {
        $this->postJson('/api/languages', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'name']);
    }
}
