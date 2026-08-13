<?php

namespace App\Providers;

use App\Repositories\Contracts\LanguageRepositoryInterface;
use App\Repositories\Contracts\TagRepositoryInterface;
use App\Repositories\Contracts\TranslationRepositoryInterface;
use App\Repositories\Eloquent\LanguageRepository;
use App\Repositories\Eloquent\TagRepository;
use App\Repositories\Eloquent\TranslationRepository;
use App\Services\Contracts\TranslationExportServiceInterface;
use App\Services\Contracts\TranslationServiceInterface;
use App\Services\TranslationExportService;
use App\Services\TranslationService;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Schema\Builder as SchemaBuilder;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TranslationRepositoryInterface::class, TranslationRepository::class);
        $this->app->bind(LanguageRepositoryInterface::class, LanguageRepository::class);
        $this->app->bind(TagRepositoryInterface::class, TagRepository::class);

        $this->app->bind(TranslationServiceInterface::class, TranslationService::class);
        $this->app->bind(TranslationExportServiceInterface::class, TranslationExportService::class);
    }

    public function boot(): void
    {

        SchemaBuilder::defaultStringLength(191);

        Authenticate::redirectUsing(fn () => null);

        RateLimiter::for('api', function ($request) {
            return $request->user()
                ? Limit::perMinute(120)->by($request->user()->id)
                : Limit::perMinute(60)->by($request->ip());
        });

        RateLimiter::for('auth', function ($request) {
            return Limit::perMinute(10)->by($request->ip());
        });
    }
}
