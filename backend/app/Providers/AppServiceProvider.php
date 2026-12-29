<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Telescope\Telescope;
use Laravel\Telescope\TelescopeServiceProvider;
use PHPOpenSourceSaver\JWTAuth\Http\Parser\AuthHeaders;
use PHPOpenSourceSaver\JWTAuth\Http\Parser\Parser;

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
            ->by($this->visitor($request)));

        RateLimiter::for('login', $this->limitGuessing(...));

        // Counted apart from the login. Somebody who tried five wrong passwords must still
        // be able to ask for a new one.
        RateLimiter::for('password', $this->limitGuessing(...));

        RateLimiter::for('register', $this->limitCreating(...));
        RateLimiter::for('order', $this->limitCreating(...));

        // The package also looks for a token in the address, where it would end up
        // in log files and in the browser history
        $this->app->extend('tymon.jwt.parser', fn (Parser $parser): Parser => $parser->setChain([new AuthHeaders]));
    }

    /** Many visitors of the live demo use the same account at the same time. */
    private function visitor(Request $request): string
    {
        $user = $request->user();

        return match (true) {
            $user === null => (string) $request->ip(),
            $user->isDemo() => $user->id.'|'.$request->ip(),
            default => (string) $user->id,
        };
    }

    /**
     * In the live demo, nobody should fill the database or reserve all crafts.
     *
     * @return list<Limit>
     */
    private function limitCreating(Request $request): array
    {
        $limits = [Limit::perMinute(10)->by('minute|'.$request->ip())];

        if (config()->boolean('shop.demo')) {
            $limits[] = Limit::perHour(20)->by('hour|'.$request->ip());
        }

        return $limits;
    }

    /**
     * Slows down guessing: for one account, and for many accounts from one place.
     *
     * @return list<Limit>
     */
    private function limitGuessing(Request $request): array
    {
        // This runs before the validation, so the email can still be anything
        $email = $request->input('email');
        $account = $request->user()->id ?? (is_string($email) ? Str::lower($email) : '');

        return [
            Limit::perMinute(5)->by($account.'|'.$request->ip()),
            Limit::perMinute(20)->by($request->ip()),
        ];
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
        Telescope::hideRequestHeaders(['cookie']);
        Telescope::hideResponseParameters(['data.access_token']);
        $this->loadMigrationsFrom(base_path('vendor/laravel/telescope/database/migrations'));
    }
}
