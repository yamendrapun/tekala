<?php

namespace Tests\Feature\Account;

use App\Enums\OrderStatus;
use App\Mail\AccountChanged;
use App\Models\Address;
use App\Models\Order;
use App\Models\ProductIdea;
use App\Models\RefreshToken;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Stripe\ApiRequestor;
use Stripe\HttpClient\CurlClient;
use Tests\Feature\Payments\FakeStripe;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->user = User::factory()->create(['name' => 'Hana Sato', 'email' => 'hana@example.com']);
        $this->actingAs($this->user);
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(CurlClient::instance());

        parent::tearDown();
    }

    public function test_the_name_and_language_change_without_a_password(): void
    {
        // The form of the website may also send the email that stays the same
        $this->patchJson('/api/v1/me', ['name' => 'Hana Mori', 'locale' => 'ja', 'email' => 'hana@example.com'])->assertOk()
            ->assertJson(['data' => ['name' => 'Hana Mori', 'locale' => 'ja', 'email' => 'hana@example.com']])
            ->assertCookieMissing('refresh_token');

        Mail::assertNothingQueued();
    }

    public function test_a_new_email_needs_the_password(): void
    {
        $this->patchJson('/api/v1/me', ['email' => 'new@example.com'])->assertJsonValidationErrors(['current_password']);
        $this->patchJson('/api/v1/me', ['email' => 'new@example.com', 'current_password' => 'wrong'])
            ->assertJsonValidationErrors(['current_password' => 'The password is incorrect.']);
        $this->assertSame('hana@example.com', $this->user->refresh()->email);

        $this->patchJson('/api/v1/me', ['email' => 'new@example.com', 'current_password' => 'password'])
            ->assertOk()->assertJsonPath('data.email', 'new@example.com');

        // The owner hears about it at the old address
        Mail::assertQueued(AccountChanged::class, fn (AccountChanged $mail): bool => $mail->hasTo('hana@example.com') && $mail->change === 'email');
        Mail::assertQueuedCount(1);
    }

    public function test_a_new_password_ends_the_other_logins(): void
    {
        $other = $this->postJson('/api/v1/auth/login', ['email' => 'hana@example.com', 'password' => 'password'])
            ->getCookie('refresh_token', decrypt: false)?->getValue();
        $this->patchJson('/api/v1/me', ['password' => 'a-new-password'])->assertJsonValidationErrors(['current_password']);

        $response = $this->patchJson('/api/v1/me', ['password' => 'a-new-password', 'current_password' => 'password'])->assertOk();

        $this->assertTrue(Hash::check('a-new-password', $this->user->refresh()->password));
        $this->assertDatabaseMissing(RefreshToken::class, ['token_hash' => RefreshToken::hash((string) $other)]);
        // This device stays logged in
        $mine = (string) $response->getCookie('refresh_token', decrypt: false)?->getValue();
        $this->assertSame(RefreshToken::hash($mine), RefreshToken::sole()->token_hash);
        Mail::assertQueued(AccountChanged::class, fn (AccountChanged $mail): bool => $mail->change === 'password');
    }

    public function test_wrong_values_are_refused(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->patchJson('/api/v1/me', [
            'name' => '', 'locale' => 'fr', 'email' => 'taken@example.com', 'password' => 'short', 'current_password' => 'password',
        ])->assertJsonValidationErrors(['name', 'locale', 'email', 'password']);

        $this->patchJson('/api/v1/me', ['is_admin' => true])->assertOk()->assertJsonPath('data.is_admin', false);
        $this->assertFalse($this->user->refresh()->is_admin);
    }

    public function test_guessing_the_password_is_slowed_down(): void
    {
        foreach (range(1, 5) as $ignored) {
            $this->deleteJson('/api/v1/me', ['current_password' => 'wrong'])->assertUnprocessable();
        }

        $this->deleteJson('/api/v1/me', ['current_password' => 'password'])->assertTooManyRequests();
        $this->assertModelExists($this->user);
    }

    public function test_deleting_the_account_keeps_only_the_orders(): void
    {
        $order = Order::factory()->shipped()->for($this->user)->create();
        Address::factory()->for($this->user)->create();
        Review::factory()->for($this->user)->create();
        ProductIdea::factory()->votedBy($this->user)->create();
        $token = $this->postJson('/api/v1/auth/login', ['email' => 'hana@example.com', 'password' => 'password'])->json('data.access_token');

        $this->deleteJson('/api/v1/me')->assertJsonValidationErrors(['current_password']);
        $this->deleteJson('/api/v1/me', ['current_password' => 'password'])->assertNoContent()->assertCookieExpired('refresh_token');

        $this->assertModelMissing($this->user);
        $this->assertNull($order->refresh()->user_id);

        foreach (['addresses', 'reviews', 'votes', 'refresh_tokens'] as $table) {
            $this->assertDatabaseEmpty($table);
        }

        $this->forgetLogin();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_an_unpaid_order_is_cancelled_with_the_account(): void
    {
        config(['services.stripe.secret' => 'sk_test_1']);
        $stripe = new FakeStripe(total: 1600);
        ApiRequestor::setHttpClient($stripe);
        $order = Order::factory()->for($this->user)->create(['stripe_session_id' => 'cs_test_1']);

        // Without Stripe, the payment page would stay open
        Exceptions::fake();
        $stripe->isDown = true;
        $this->deleteJson('/api/v1/me', ['current_password' => 'password'])->assertServiceUnavailable();
        $this->assertModelExists($this->user);

        $stripe->isDown = false;
        $this->deleteJson('/api/v1/me', ['current_password' => 'password'])->assertNoContent();
        $this->assertSame('expired', $stripe->status);
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
    }

    public function test_an_account_with_a_paid_order_or_an_admin_stays(): void
    {
        Order::factory()->paid()->for($this->user)->create();
        $this->deleteJson('/api/v1/me', ['current_password' => 'password'])->assertConflict()
            ->assertJsonPath('message', 'You still have an order that has not been sent. Please wait until it is on its way.');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->deleteJson('/api/v1/me', ['current_password' => 'password'])->assertConflict();

        $this->assertModelExists($this->user);
        $this->assertModelExists($admin);
    }
}
