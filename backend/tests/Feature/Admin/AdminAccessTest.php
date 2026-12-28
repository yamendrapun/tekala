<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Goes through the real list of addresses, so that a new one can't be forgotten.
     */
    public function test_only_an_admin_gets_in(): void
    {
        $routes = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'api/v1/admin'));
        $this->assertGreaterThanOrEqual(16, $routes->count());
        $this->withoutMiddleware('throttle:api');

        $requests = $routes->map(fn (Route $route): array => [
            $route->methods()[0],
            '/'.str_replace(['{id}', '{number}'], ['1', 'TK-22222222'], $route->uri()),
        ]);

        foreach ($requests as [$method, $address]) {
            $this->json($method, $address)->assertUnauthorized();
        }

        $this->actingAs(User::factory()->create());

        foreach ($requests as [$method, $address]) {
            $this->json($method, $address)->assertForbidden();
        }
    }

    public function test_an_admin_who_loses_the_right_is_stopped_at_once(): void
    {
        $admin = User::factory()->admin()->create();
        $token = $this->postJson('/api/v1/auth/login', ['email' => $admin->email, 'password' => 'password'])->json('data.access_token');
        $this->forgetLogin();
        $this->withToken($token)->getJson('/api/v1/admin/overview')->assertOk();

        $admin->forceFill(['is_admin' => false])->save();
        $this->forgetLogin();

        $this->withToken($token)->getJson('/api/v1/admin/overview')->assertForbidden();
    }
}
