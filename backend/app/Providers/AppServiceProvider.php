<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Telescope\TelescopeServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerTelescope();
    }

    public function boot(): void
    {
        // Finds slow queries and misspelled columns during development
        Model::shouldBeStrict(! $this->app->isProduction());

        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)
            ->by($request->user()->id ?? $request->ip()));
    }

    /**
     * Telescope shows every request, query and email, so it must never run online.
     * It is a development package and doesn't even exist there.
     */
    private function registerTelescope(): void
    {
        if (! $this->app->isLocal() || ! class_exists(TelescopeServiceProvider::class)) {
            return;
        }

        $this->app->register(TelescopeServiceProvider::class);
        $this->loadMigrationsFrom(base_path('vendor/laravel/telescope/database/migrations'));
    }
}
