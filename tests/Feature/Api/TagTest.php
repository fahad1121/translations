<?php

namespace Tests\Feature\Api;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_it_lists_tags(): void
    {
        Tag::factory()->create(['name' => 'web']);
        Tag::factory()->create(['name' => 'mobile']);

        $this->getJson('/api/tags')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_it_creates_a_tag(): void
    {
        $this->postJson('/api/tags', ['name' => 'desktop'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'desktop');

        $this->assertDatabaseHas('tags', ['name' => 'desktop']);
    }

    public function test_it_rejects_a_duplicate_tag_name(): void
    {
        Tag::factory()->create(['name' => 'web']);

        $this->postJson('/api/tags', ['name' => 'web'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }
}
