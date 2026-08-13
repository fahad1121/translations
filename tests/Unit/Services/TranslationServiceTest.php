<?php

namespace Tests\Unit\Services;

use App\Models\TranslationKey;
use App\Repositories\Contracts\TranslationRepositoryInterface;
use App\Services\TranslationCacheManager;
use App\Services\TranslationService;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use Tests\TestCase;

class TranslationServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private TranslationRepositoryInterface&MockInterface $repository;

    private TranslationCacheManager&MockInterface $cache;

    private TranslationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = Mockery::mock(TranslationRepositoryInterface::class);
        $this->cache = Mockery::mock(TranslationCacheManager::class);
        $this->service = new TranslationService($this->repository, $this->cache);
    }

    public function test_search_delegates_straight_to_the_repository(): void
    {
        $paginator = Mockery::mock(CursorPaginator::class);

        $this->repository->shouldReceive('search')
            ->once()
            ->with(['key' => 'auth'], 25)
            ->andReturn($paginator);

        $this->assertSame($paginator, $this->service->search(['key' => 'auth'], 25));
    }

    public function test_create_persists_then_invalidates_the_export_cache(): void
    {
        $translationKey = Mockery::mock(TranslationKey::class);
        $data = ['key' => 'auth.login.title', 'translations' => ['en' => 'Login']];

        $this->repository->shouldReceive('create')->once()->with($data)->andReturn($translationKey);
        $this->cache->shouldReceive('bumpVersion')->once();

        $this->assertSame($translationKey, $this->service->create($data));
    }

    public function test_update_persists_then_invalidates_the_export_cache(): void
    {
        $translationKey = Mockery::mock(TranslationKey::class);
        $updated = Mockery::mock(TranslationKey::class);
        $data = ['translations' => ['en' => 'Sign in']];

        $this->repository->shouldReceive('update')->once()->with($translationKey, $data)->andReturn($updated);
        $this->cache->shouldReceive('bumpVersion')->once();

        $this->assertSame($updated, $this->service->update($translationKey, $data));
    }

    public function test_delete_removes_then_invalidates_the_export_cache(): void
    {
        $translationKey = Mockery::mock(TranslationKey::class);

        $this->repository->shouldReceive('delete')->once()->with($translationKey);
        $this->cache->shouldReceive('bumpVersion')->once();

        $this->service->delete($translationKey);
    }
}
