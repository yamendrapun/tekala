<?php

namespace Tests\Feature\Admin;

use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;

class DemoAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['shop.demo' => true]);
        $this->customer = User::factory()->create(['name' => 'Hana Sato', 'email' => 'customer@example.com']);
        $this->admin = User::factory()->admin()->create(['email' => 'admin@example.com']);
    }

    /**
     * Goes through the real list of addresses, so that a new one can't be forgotten.
     */
    public function test_the_demo_admin_looks_but_changes_nothing(): void
    {
        $this->withoutMiddleware('throttle:api');
        $routes = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'api/v1/admin') && $route->methods()[0] !== 'GET');
        $this->assertGreaterThanOrEqual(16, $routes->count());
        $this->actingAs($this->admin);

        foreach ($routes as $route) {
            $address = '/'.str_replace(['{id}', '{number}'], ['1', 'TK-22222222'], $route->uri());
            $this->json($route->methods()[0], $address)->assertConflict()
                ->assertJsonPath('message', 'This is a demo account, so nothing is saved here.');
        }

        foreach (['overview', 'categories', 'products', 'orders', 'reviews', 'product-ideas'] as $page) {
            $this->getJson("/api/v1/admin/$page")->assertOk();
        }
    }

    public function test_the_shared_account_and_its_addresses_stay_the_same(): void
    {
        $address = Address::factory()->for($this->customer)->create();
        $this->actingAs($this->customer);

        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.is_demo', true);
        $this->patchJson('/api/v1/me', ['name' => 'Somebody'])->assertConflict();
        $this->patchJson('/api/v1/me', ['password' => 'new-password-1', 'current_password' => 'password'])->assertConflict();
        $this->deleteJson('/api/v1/me', ['current_password' => 'password'])->assertConflict();
        $this->postJson('/api/v1/addresses', $address->only(['name', 'phone', 'postal_code', 'prefecture', 'city', 'line1']))->assertConflict();
        $this->patchJson("/api/v1/addresses/$address->id", ['name' => 'Somebody'])->assertConflict();
        $this->deleteJson("/api/v1/addresses/$address->id")->assertConflict();

        $this->assertSame('Hana Sato', $this->customer->refresh()->name);
        $this->assertSame(1, $this->customer->addresses()->count());
    }

    public function test_the_demo_customer_can_order(): void
    {
        $address = Address::factory()->for($this->customer)->create();
        $product = Product::factory()->create(['price' => 1000, 'stock' => 1]);

        $this->actingAs($this->customer)->postJson('/api/v1/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'address_id' => $address->id,
            'total' => 1600,
        ])->assertCreated();
    }

    public function test_the_demo_admin_does_not_see_who_other_visitors_are(): void
    {
        $visitor = User::factory()->create(['name' => 'Bina Rai', 'email' => 'bina@example.org']);
        $order = Order::factory()->paid()->for($visitor)->create(['ship_name' => 'Bina Rai', 'ship_phone' => '0355551234']);
        $withoutAccount = Order::factory()->shipped()->create(['user_id' => null, 'ship_name' => 'Bina Rai']);
        $demoOrder = Order::factory()->paid()->for($this->customer)->create(['ship_name' => 'Hana Sato']);
        Review::factory()->for($visitor)->create();
        $this->actingAs($this->admin);

        foreach (['orders', "orders/$order->number", "orders/$withoutAccount->number", 'reviews'] as $page) {
            $text = (string) $this->getJson("/api/v1/admin/$page")->assertOk()->getContent();
            $this->assertStringNotContainsString('Bina', $text, $page);
            $this->assertStringNotContainsString('bina@', $text, $page);
            $this->assertStringNotContainsString('0355551234', $text, $page);
        }
        $this->getJson("/api/v1/admin/orders/$order->number")
            ->assertJsonPath('data.customer.name', 'B. R.')
            ->assertJsonPath('data.address.city', '•••');

        // Otherwise somebody could guess an email letter by letter
        $this->getJson('/api/v1/admin/orders?search=bina')->assertJsonPath('meta.total', 0);
        $this->getJson("/api/v1/admin/orders?search=$order->number")->assertJsonPath('meta.total', 1);

        // The demo customer is made up
        $this->getJson("/api/v1/admin/orders/$demoOrder->number")
            ->assertJsonPath('data.customer.email', 'customer@example.com')
            ->assertJsonPath('data.address.name', 'Hana Sato');
    }

    public function test_the_owner_keeps_all_rights_in_the_demo(): void
    {
        $order = Order::factory()->paid()->for(User::factory()->create(['email' => 'bina@example.org']))->create();
        $this->actingAs(User::factory()->admin()->create(['email' => 'owner@example.org']));

        $this->getJson('/api/v1/me')->assertJsonPath('data.is_demo', false);
        $this->getJson("/api/v1/admin/orders/$order->number")->assertJsonPath('data.customer.email', 'bina@example.org');
        $this->postJson('/api/v1/admin/categories', ['slug' => 'toys', 'name_en' => 'Toys', 'name_ja' => 'おもちゃ'])->assertCreated();
    }

    public function test_nothing_is_limited_outside_the_demo(): void
    {
        config(['shop.demo' => false]);
        $this->actingAs($this->admin);

        $this->getJson('/api/v1/me')->assertJsonPath('data.is_demo', false);
        $this->postJson('/api/v1/admin/categories', ['slug' => 'toys', 'name_en' => 'Toys', 'name_ja' => 'おもちゃ'])->assertCreated();
        $this->patchJson('/api/v1/me', ['name' => 'Somebody'])->assertOk();
    }
}
