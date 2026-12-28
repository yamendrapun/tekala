<?php

namespace Tests\Feature\Payments;

use App\Enums\OrderStatus;
use App\Mail\OrderPaid;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Stripe\ApiRequestor;
use Stripe\HttpClient\CurlClient;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private const string WEBHOOK_SECRET = 'whsec_test';

    private User $user;

    private Product $product;

    private Order $order;

    private FakeStripe $stripe;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.stripe' => ['secret' => 'sk_test_1', 'webhook_secret' => self::WEBHOOK_SECRET]]);
        Mail::fake();

        $this->user = User::factory()->create(['email' => 'hana@example.com', 'locale' => 'ja']);
        $this->product = Product::factory()->create(['name_en' => 'Tea bowl', 'name_ja' => '抹茶碗', 'price' => 3200, 'stock' => 5]);

        $number = $this->actingAs($this->user)->postJson('/api/v1/orders', [
            'items' => [['product_id' => $this->product->id, 'quantity' => 2]],
            'address_id' => Address::factory()->for($this->user)->create()->id,
            'total' => 7000,
        ])->assertCreated()->json('data.number');

        $this->order = Order::where('number', $number)->sole();
        $this->stripe = new FakeStripe(total: 7000);
        ApiRequestor::setHttpClient($this->stripe);
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(CurlClient::instance());

        parent::tearDown();
    }

    public function test_the_customer_gets_a_payment_page(): void
    {
        $this->pay()->assertOk()->assertExactJson(['data' => ['url' => 'https://checkout.stripe.com/c/pay/cs_test_1']]);

        [$method, $path, $sent, $headers] = $this->stripe->requests[0];
        $this->assertSame(['POST', '/v1/checkout/sessions'], [$method, $path]);
        $this->assertSame('hana@example.com', $sent['customer_email']);
        $this->assertSame($this->order->number, $sent['client_reference_id']);
        $this->assertSame(['card'], $sent['allowed_payment_method_types']);
        $this->assertStringEndsWith("/orders/{$this->order->number}?payment=done", $sent['success_url']);
        $this->assertContains("Idempotency-Key: order-{$this->order->number}-en", $headers);

        // What Stripe adds up must be the total of the order
        $this->assertSame(['Tea bowl', 'Shipping'], array_column(array_column(array_column($sent['line_items'], 'price_data'), 'product_data'), 'name'));
        $this->assertSame(7000, array_sum(array_map(
            fn (array $line): int => $line['price_data']['unit_amount'] * $line['quantity'],
            $sent['line_items'],
        )));

        // Stripe accepts 30 minutes to 24 hours
        $this->assertGreaterThanOrEqual(now()->addMinutes(30)->getTimestamp(), $sent['expires_at']);
    }

    public function test_the_same_page_is_used_again(): void
    {
        $this->pay()->assertOk();
        $this->pay()->assertOk();

        $this->assertSame(['POST', 'GET'], array_column($this->stripe->requests, 0));
    }

    public function test_stripe_marks_the_order_as_paid(): void
    {
        $this->pay();
        $this->stripe->status = 'complete';

        $this->webhook()->assertNoContent();

        $this->getJson("/api/v1/orders/{$this->order->number}")->assertJsonPath('data.status', 'paid');
        $this->order->refresh();
        $this->assertNotNull($this->order->paid_at);
        $this->assertSame('pi_1', $this->order->stripe_payment_intent_id);
        $this->assertSame(3, $this->product->refresh()->stock);
        Mail::assertQueued(OrderPaid::class, fn (OrderPaid $mail): bool => $mail->hasTo('hana@example.com') && $mail->locale === 'ja');
    }

    public function test_a_payment_that_is_reported_twice_counts_once(): void
    {
        $this->pay();
        $this->stripe->status = 'complete';
        Log::shouldReceive('critical')->never();

        $this->webhook()->assertNoContent();
        $this->webhook()->assertNoContent();

        Mail::assertQueuedCount(1);
    }

    public function test_a_message_that_is_not_from_stripe_is_refused(): void
    {
        $this->pay();
        $this->stripe->status = 'complete';

        $this->webhook(secret: 'whsec_wrong')->assertBadRequest();
        $this->webhook(sentAt: time() - 600)->assertBadRequest();
        $this->postJson('/api/v1/stripe/webhook', ['type' => 'checkout.session.completed'])->assertBadRequest();

        // Without a secret on the server, an empty one must not work either
        config(['services.stripe.webhook_secret' => null]);
        $this->webhook(secret: '')->assertServiceUnavailable();

        $this->assertSame(OrderStatus::Pending, $this->order->refresh()->status);
    }

    public function test_other_messages_change_nothing(): void
    {
        $this->pay();

        $this->webhook('checkout.session.expired')->assertNoContent();
        // Finished, but the money has not arrived
        $this->webhook()->assertNoContent();

        $this->assertSame(OrderStatus::Pending, $this->order->refresh()->status);
    }

    public function test_a_wrong_amount_is_not_accepted(): void
    {
        $this->pay();
        $this->stripe = new FakeStripe(total: 1);
        $this->stripe->status = 'complete';
        Log::shouldReceive('critical')->once();

        $this->webhook()->assertNoContent();

        $this->assertSame(OrderStatus::Pending, $this->order->refresh()->status);
    }

    public function test_cancelling_closes_the_payment_page_first(): void
    {
        $this->pay();

        $this->cancel()->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->assertSame('expired', $this->stripe->status);
        $this->assertSame(5, $this->product->refresh()->stock);
        $this->pay()->assertConflict()->assertJsonPath('message', 'This order can no longer be paid.');
    }

    public function test_an_order_that_was_just_paid_is_not_cancelled(): void
    {
        $this->pay();
        // Paid, but Stripe's message has not arrived yet
        $this->stripe->status = 'complete';

        $this->travel(31)->minutes();
        $this->artisan('orders:cancel-expired')->doesntExpectOutput("Cancelled {$this->order->number}");

        $this->assertSame(OrderStatus::Paid, $this->order->refresh()->status);
        $this->assertSame(3, $this->product->refresh()->stock);
        Mail::assertQueuedCount(1);
    }

    public function test_an_order_is_kept_while_stripe_can_not_be_reached(): void
    {
        Exceptions::fake();
        $this->pay();
        $this->stripe->isDown = true;

        $this->cancel()->assertServiceUnavailable()->assertJsonPath('message', "The payment service can't be reached. Please try again in a moment.");
        $this->travel(31)->minutes();
        $this->artisan('orders:cancel-expired')->assertSuccessful();
        $this->assertSame(OrderStatus::Pending, $this->order->refresh()->status);

        $this->stripe->isDown = false;
        $this->artisan('orders:cancel-expired');
        $this->assertSame(OrderStatus::Cancelled, $this->order->refresh()->status);
    }

    public function test_an_order_can_not_be_paid_after_30_minutes(): void
    {
        $this->travel(31)->minutes();

        $this->pay()->assertConflict();
        $this->assertSame([], $this->stripe->requests);
    }

    public function test_a_key_for_real_money_is_refused(): void
    {
        Exceptions::fake();
        config(['services.stripe.secret' => 'sk_live_1']);

        $this->pay()->assertServiceUnavailable();
        $this->assertSame([], $this->stripe->requests);
    }

    public function test_another_customers_order_can_not_be_paid(): void
    {
        $this->actingAs(User::factory()->create());

        $this->pay()->assertNotFound();
    }

    public function test_the_email_shows_the_order_in_the_language_of_the_customer(): void
    {
        $mail = (new OrderPaid($this->order))->locale('ja');

        $mail->assertHasSubject("ご注文ありがとうございます（{$this->order->number}）");
        $mail->assertSeeInOrderInHtml(['抹茶碗', '¥6,400', '送料', '¥600', '¥7,000', '¥636']);
        $mail->assertSeeInText($this->order->number);
    }

    /** @return TestResponse<Response> */
    private function pay(): TestResponse
    {
        return $this->postJson("/api/v1/orders/{$this->order->number}/payment");
    }

    /** @return TestResponse<Response> */
    private function cancel(): TestResponse
    {
        return $this->postJson("/api/v1/orders/{$this->order->number}/cancel");
    }

    /**
     * Send a message in the way that Stripe does.
     *
     * @return TestResponse<Response>
     */
    private function webhook(
        string $type = 'checkout.session.completed',
        string $secret = self::WEBHOOK_SECRET,
        ?int $sentAt = null,
    ): TestResponse {
        $sentAt ??= time();
        $body = (string) json_encode([
            'id' => 'evt_1',
            'object' => 'event',
            'type' => $type,
            'data' => ['object' => $this->stripe->session()],
        ]);
        $signature = hash_hmac('sha256', "$sentAt.$body", $secret);

        return $this->call('POST', '/api/v1/stripe/webhook', server: [
            'HTTP_STRIPE_SIGNATURE' => "t=$sentAt,v1=$signature",
            'CONTENT_TYPE' => 'application/json',
        ], content: $body);
    }
}
