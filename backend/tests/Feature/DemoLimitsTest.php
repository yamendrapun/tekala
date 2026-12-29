<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductIdea;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DemoLimitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_visitor_does_not_use_up_the_requests_of_the_shared_account(): void
    {
        config(['shop.demo' => true]);
        $this->actingAs(User::factory()->create(['email' => 'customer@example.com']));

        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/status')->assertOk();
        }

        $this->getJson('/api/v1/status')->assertTooManyRequests();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->getJson('/api/v1/status')->assertOk();
    }

    public function test_one_visitor_of_the_demo_can_not_place_endless_orders(): void
    {
        config(['shop.demo' => true]);
        $this->actingAs(User::factory()->create());

        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/v1/orders')->assertUnprocessable();
            $this->travel(1)->minutes();
        }

        $this->postJson('/api/v1/orders')->assertTooManyRequests();
        config(['shop.demo' => false]);
        $this->postJson('/api/v1/orders')->assertUnprocessable();
    }

    public function test_one_visitor_of_the_demo_can_not_open_endless_accounts(): void
    {
        config(['shop.demo' => true]);

        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/v1/auth/register')->assertUnprocessable();
            $this->travel(1)->minutes();
        }

        $this->postJson('/api/v1/auth/register')->assertTooManyRequests();
    }

    /** The live demo sends emails right after the answer, because no job runs every minute there. */
    public function test_emails_go_out_without_a_waiting_queue(): void
    {
        config(['queue.default' => 'deferred', 'mail.default' => 'array']);
        $product = Product::factory()->create();
        $idea = ProductIdea::factory()->create();
        $voters = User::factory()->count(2)->create();
        $voters->each(fn (User $user) => $idea->votes()->create(['user_id' => $user->id]));

        $this->actingAs(User::factory()->admin()->create())
            ->patchJson("/api/v1/admin/product-ideas/$idea->id", ['status' => 'in_shop', 'product_id' => $product->id])
            ->assertOk();

        $transport = Mail::mailer('array')->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $this->assertCount(2, $transport->messages());
        $this->assertSame(0, $idea->votes()->whereNull('notified_at')->count());
    }
}
