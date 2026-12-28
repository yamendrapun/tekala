<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Laravel\Telescope\TelescopeServiceProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TelescopeTest extends TestCase
{
    #[TestWith(['local', true])]
    #[TestWith(['production', false])]
    #[TestWith(['staging', false])]
    public function test_telescope_only_starts_in_development(string $environment, bool $starts): void
    {
        $this->app->detectEnvironment(fn (): string => $environment);

        (new AppServiceProvider($this->app))->register();

        $this->assertSame($starts, $this->app->providerIsLoaded(TelescopeServiceProvider::class));
    }
}
