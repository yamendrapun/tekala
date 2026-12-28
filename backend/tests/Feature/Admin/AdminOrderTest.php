<?php

namespace Tests\Feature\Admin;

use App\Actions\Orders\MarkOrderPaid;
use App\Mail\OrderRefunded;
use App\Mail\OrderShipped;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Stripe\ApiRequestor;
use Stripe\HttpClient\CurlClient;
use Tests\Feature\Payments\FakeStripe;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    private FakeStripe $stripe;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.stripe.secret' => 'sk_test_1']);
        Mail::fake();
        $this->stripe = new FakeStripe(total: 1600);
        ApiRequestor::setHttpClient($this->stripe);
        $this->actingAs(User::factory()->admin()->create());
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(CurlClient::instance());

        parent::tearDown();
    }

    public function test_the_admin_finds_orders(): void
    {
        $hana = User::factory()->create(['email' => 'hana@example.com']);
        $paid = Order::factory()->paid()->for($hana)->create();
        $pending = Order::factory()->create(['ship_name' => 'Bina Rai']);
        $withoutAccount = Order::factory()->shipped()->create(['user_id' => null]);

        $this->getJson('/api/v1/admin/orders')->assertOk()
            ->assertJsonPath('data.*.number', [$withoutAccount->number, $pending->number, $paid->number])
            ->assertJsonPath('data.0.customer', null)
            ->assertJsonPath('data.2.customer.email', 'hana@example.com');

        foreach (['status=paid' => $paid, 'search=hana@' => $paid, 'search=Bina' => $pending, "search=$paid->number" => $paid] as $query => $order) {
            $this->getJson("/api/v1/admin/orders?$query")->assertJsonPath('data.*.number', [$order->number]);
        }

        $this->getJson('/api/v1/admin/orders?search=%25')->assertJsonPath('data', []);
        $this->getJson('/api/v1/admin/orders?status=lost')->assertJsonValidationErrors(['status']);
        $this->getJson("/api/v1/admin/orders/$paid->number")->assertOk()->assertJsonPath('data.address.city', '千代田区');
        $this->getJson('/api/v1/admin/orders/TK-22222222')->assertNotFound();
    }

    public function test_a_paid_order_is_shipped(): void
    {
        $order = Order::factory()->paid()->for(User::factory()->create(['locale' => 'ja']))->create();

        $this->postJson("/api/v1/admin/orders/$order->number/ship")->assertOk()->assertJsonPath('data.status', 'shipped');

        $this->assertNotNull($order->refresh()->shipped_at);
        Mail::assertQueued(OrderShipped::class, fn (OrderShipped $mail): bool => $mail->hasTo($order->user->email ?? '') && $mail->locale === 'ja');

        // Pressing the button twice sends no second email, and the parcel is gone
        $this->postJson("/api/v1/admin/orders/$order->number/ship")->assertConflict();
        $this->postJson("/api/v1/admin/orders/$order->number/cancel")->assertConflict();
        Mail::assertQueuedCount(1);
        $this->assertSame([], $this->stripe->requests);
    }

    public function test_an_unpaid_order_is_not_shipped(): void
    {
        foreach ([Order::factory()->create(), Order::factory()->refunded()->create()] as $order) {
            $this->postJson("/api/v1/admin/orders/$order->number/ship")->assertConflict()
                ->assertJsonPath('message', 'Only a paid order can be shipped.');
        }

        Mail::assertNothingQueued();
    }

    public function test_an_unpaid_order_is_cancelled_without_a_refund(): void
    {
        [$order, $product] = $this->order(Order::factory()->create());

        $this->postJson("/api/v1/admin/orders/$order->number/cancel")->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.refunded_at', null);

        $this->assertSame(7, $product->refresh()->stock);
        $this->assertSame([], $this->stripe->requests);
    }

    public function test_cancelling_a_paid_order_gives_the_money_back(): void
    {
        [$order, $product] = $this->order(Order::factory()->paid()->create());

        $this->postJson("/api/v1/admin/orders/$order->number/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');

        [$method, $path, $sent, $headers] = $this->stripe->requests[0];
        $this->assertSame(['POST', '/v1/refunds', ['payment_intent' => 'pi_1']], [$method, $path, $sent]);
        $this->assertContains("Idempotency-Key: refund-$order->number", $headers);
        $this->assertNotNull($order->refresh()->refunded_at);
        $this->assertSame(7, $product->refresh()->stock);
        Mail::assertQueued(OrderRefunded::class);

        $this->postJson("/api/v1/admin/orders/$order->number/cancel")->assertConflict();
        $this->assertCount(1, $this->stripe->requests);
        $this->assertSame(7, $product->refresh()->stock);
    }

    public function test_nothing_changes_while_stripe_can_not_be_reached(): void
    {
        Exceptions::fake();
        [$order, $product] = $this->order(Order::factory()->paid()->create());
        $this->stripe->isDown = true;

        $this->postJson("/api/v1/admin/orders/$order->number/cancel")->assertServiceUnavailable();

        $this->assertNull($order->refresh()->refunded_at);
        $this->assertSame('paid', $order->status->value);
        $this->assertSame(5, $product->refresh()->stock);
        Mail::assertNothingQueued();
    }

    public function test_a_refund_that_stripe_knows_already_is_fine(): void
    {
        $order = Order::factory()->paid()->create();
        $this->stripe->isRefunded = true;

        $this->postJson("/api/v1/admin/orders/$order->number/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
    }

    public function test_an_old_message_about_a_refunded_order_changes_nothing(): void
    {
        $order = Order::factory()->refunded()->create(['stripe_session_id' => 'cs_test_1']);
        Log::shouldReceive('critical')->never();

        app(MarkOrderPaid::class)->handle(new CheckoutSession('cs_test_1', false, false, true, 1600));

        $this->assertSame('cancelled', $order->refresh()->status->value);
    }

    public function test_the_emails(): void
    {
        [$order] = $this->order(Order::factory()->paid()->create());

        (new OrderShipped($order))->locale('ja')
            ->assertHasSubject("商品を発送いたしました（{$order->number}）")
            ->assertSeeInOrderInHtml(['発送いたしました', 'テスト品', '¥1,600']);
        (new OrderRefunded($order))->locale('en')
            ->assertHasSubject("Your order {$order->number} was cancelled")
            ->assertSeeInHtml('We have returned ¥1,600 to your card.');
    }

    public function test_the_overview(): void
    {
        // Already the next day in Japan, where the shop is
        $this->travelTo('2027-01-10 15:30:00');
        Order::factory()->paid()->create(['paid_at' => '2027-01-10 14:59:59', 'total' => 1000]);
        Order::factory()->paid()->create(['total' => 2000]);
        Order::factory()->shipped()->create(['total' => 4000]);
        Order::factory()->refunded()->create();
        Order::factory()->create();
        Order::factory()->shipped()->create(['paid_at' => '2026-12-01 00:00:00']);
        $low = Product::factory()->create(['stock' => 3]);
        $soldOut = Product::factory()->soldOut()->create();
        Product::factory()->create(['stock' => 4]);
        Product::factory()->soldOut()->hidden()->create();

        $this->getJson('/api/v1/admin/overview')->assertOk()
            ->assertJsonPath('data.sales', [
                'today' => ['orders' => 2, 'total' => 6000],
                'last_30_days' => ['orders' => 3, 'total' => 7000],
            ])
            ->assertJsonPath('data.orders_to_ship', 2)
            ->assertJsonPath('data.low_stock.*.id', [$soldOut->id, $low->id]);
    }

    /** @return array{Order, Product} The order has 2 of the craft, and 5 are left */
    private function order(Order $order): array
    {
        $product = Product::factory()->create(['stock' => 5]);
        $order->items()->create([
            'product_id' => $product->id, 'name_en' => 'Test craft', 'name_ja' => 'テスト品', 'unit_price' => 500, 'quantity' => 2,
        ]);

        return [$order, $product];
    }
}
