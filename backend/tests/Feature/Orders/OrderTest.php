<?php

namespace Tests\Feature\Orders;

use App\Actions\Orders\CancelOrder;
use App\Actions\Stock\ChangeStock;
use App\Enums\OrderStatus;
use App\Enums\StockReason;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Address $address;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->address = Address::factory()->for($this->user)->create();
        $this->actingAs($this->user);
    }

    public function test_a_customer_places_an_order(): void
    {
        $this->freezeSecond();
        $scarf = $this->product(price: 4800, stock: 5);
        $bowl = $this->product(price: 1600, stock: 3);

        $response = $this->placeOrder([$scarf->id => 1, $bowl->id => 2], total: 8600)
            ->assertCreated()
            ->assertJson(['data' => [
                'status' => 'pending',
                'subtotal' => 8000,
                'shipping_fee' => 600,
                'total' => 8600,
                'tax' => 781,
                'paid_at' => null,
                'expires_at' => now()->addMinutes(30)->toIso8601ZuluString(),
                'address' => ['name' => '佐藤 花', 'postal_code' => '100-0001'],
                'items' => [
                    ['product_id' => $scarf->id, 'unit_price' => 4800, 'quantity' => 1, 'total' => 4800],
                    ['product_id' => $bowl->id, 'unit_price' => 1600, 'quantity' => 2, 'total' => 3200],
                ],
            ]]);

        $this->assertMatchesRegularExpression('/^TK-[2-9A-HJ-NP-Z]{8}$/', $response->json('data.number'));
        $this->assertStock($scarf, 4);
        $this->assertStock($bowl, 1);
    }

    public function test_an_order_never_changes_later(): void
    {
        $product = $this->product(price: 1000);
        $number = $this->placeOrder([$product->id => 1], total: 1600)->json('data.number');

        $product->update(['name_en' => 'New name', 'price' => 9000]);
        $this->address->delete();
        $this->getJson("/api/v1/orders/$number")
            ->assertJsonPath('data.items.0.name', 'Test craft')
            ->assertJsonPath('data.items.0.unit_price', 1000)
            ->assertJsonPath('data.address.city', '千代田区');

        $product->delete();
        $this->getJson("/api/v1/orders/$number", ['Accept-Language' => 'ja'])
            ->assertJsonPath('data.items.0.name', 'テスト品')
            ->assertJsonPath('data.items.0.product_id', null);
        $this->postJson("/api/v1/orders/$number/cancel")->assertOk();
    }

    public function test_nobody_can_buy_more_than_there_is(): void
    {
        $plenty = $this->product(stock: 9);
        $few = $this->product(stock: 2);

        $this->placeOrder([$plenty->id => 1, $few->id => 3], total: 4600)
            ->assertConflict()
            ->assertJsonPath('message', 'Sorry, there are not enough left of "Test craft" (2 in stock).');

        // Nothing of the order may stay behind
        $this->assertDatabaseEmpty(Order::class);
        $this->assertStock($plenty, 9);
        $this->assertStock($few, 2);
    }

    public function test_a_hidden_craft_can_not_be_bought(): void
    {
        $product = $this->product();
        $product->update(['is_published' => false]);

        $this->placeOrder([$product->id => 1], total: 1600)->assertConflict();
    }

    public function test_a_changed_price_stops_the_order(): void
    {
        $product = $this->product(price: 1000);
        $product->update(['price' => 1200]);

        $this->placeOrder([$product->id => 1], total: 1600)
            ->assertConflict()
            ->assertJsonPath('message', 'A price has changed. Please check your cart again.');
        $this->assertStock($product, 5);
    }

    public function test_an_order_needs_an_address_of_the_customer(): void
    {
        $product = $this->product();
        $this->address = Address::factory()->create();

        $this->placeOrder([$product->id => 1], total: 1600)->assertJsonValidationErrors('address_id');
        $this->postJson('/api/v1/orders')->assertJsonValidationErrors(['items', 'address_id', 'total']);
        $this->assertDatabaseEmpty(Order::class);
    }

    public function test_a_customer_sees_only_their_own_orders(): void
    {
        $product = $this->product();
        $first = $this->placeOrder([$product->id => 1], total: 1600)->json('data.number');
        $second = $this->placeOrder([$product->id => 2], total: 2600)->json('data.number');

        $list = $this->getJson('/api/v1/orders')->assertOk()->assertJsonPath('meta.total', 2);
        $this->assertSame([$second, $first], $list->json('data.*.number'));
        $this->getJson('/api/v1/orders?per_page=1')->assertJsonCount(1, 'data');

        $this->actingAs(User::factory()->create());
        $this->getJson('/api/v1/orders')->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/orders/$first")->assertNotFound();
        $this->postJson("/api/v1/orders/$first/cancel")->assertNotFound();
    }

    public function test_an_unpaid_order_can_be_cancelled_once(): void
    {
        $product = $this->product(stock: 5);
        $number = $this->placeOrder([$product->id => 2], total: 2600)->json('data.number');

        $this->postJson("/api/v1/orders/$number/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->postJson("/api/v1/orders/$number/cancel")->assertConflict()
            ->assertJsonPath('message', 'This order can no longer be cancelled.');

        $this->assertStock($product, 5);
    }

    public function test_a_paid_order_can_not_be_cancelled_by_the_customer(): void
    {
        $product = $this->product(stock: 5);
        $order = Order::where('number', $this->placeOrder([$product->id => 1], total: 1600)->json('data.number'))->sole();

        // Paid while the customer still sees the old page
        Order::whereKey($order->id)->update(['status' => OrderStatus::Paid]);

        $this->assertFalse($this->app->make(CancelOrder::class)->handle($order));
        $this->assertStock($product, 4);
    }

    public function test_unpaid_orders_are_cancelled_after_30_minutes(): void
    {
        $product = $this->product(stock: 5);
        $unpaid = $this->placeOrder([$product->id => 1], total: 1600)->json('data.number');
        $paid = $this->placeOrder([$product->id => 1], total: 1600)->json('data.number');
        Order::where('number', $paid)->update(['status' => OrderStatus::Paid]);

        $this->travel(29)->minutes();
        $this->artisan('orders:cancel-expired');
        $this->assertStock($product, 3);

        $this->travel(1)->minutes();
        $this->artisan('orders:cancel-expired')->expectsOutput("Cancelled $unpaid");
        $this->assertStock($product, 4);
        $this->assertSame(OrderStatus::Paid, Order::where('number', $paid)->sole()->status);
    }

    public function test_orders_stay_when_the_account_is_deleted(): void
    {
        $this->placeOrder([$this->product()->id => 1], total: 1600)->assertCreated();

        $this->user->delete();

        $this->assertNull(Order::sole()->user_id);
        $this->assertDatabaseEmpty(Address::class);
    }

    public function test_a_visitor_has_to_log_in_first(): void
    {
        $this->forgetLogin();

        $this->getJson('/api/v1/orders')->assertUnauthorized();
        $this->postJson('/api/v1/orders')->assertUnauthorized();
    }

    private function product(int $price = 1000, int $stock = 5): Product
    {
        $product = Product::factory()->soldOut()->create(['price' => $price]);
        $this->app->make(ChangeStock::class)->handle($product, $stock, StockReason::Restock);

        return $product;
    }

    /**
     * @param  array<int, int>  $quantities
     * @return TestResponse<Response>
     */
    private function placeOrder(array $quantities, int $total): TestResponse
    {
        return $this->postJson('/api/v1/orders', [
            'items' => array_map(
                fn (int $id, int $quantity): array => ['product_id' => $id, 'quantity' => $quantity],
                array_keys($quantities),
                $quantities,
            ),
            'address_id' => $this->address->id,
            'total' => $total,
        ]);
    }

    /** The number and its history must always agree. */
    private function assertStock(Product $product, int $expected): void
    {
        $this->assertSame($expected, $product->refresh()->stock);
        $this->assertSame($expected, (int) $product->stockMovements()->sum('change'));
    }
}
