<?php

namespace Tests\Feature\Reviews;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Database\Factories\OrderFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private const string REVIEWS = '/api/v1/products/scarf/reviews';

    private User $user;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => 'Hana Sato']);
        $this->product = Product::factory()->create(['slug' => 'scarf']);
    }

    public function test_a_customer_reviews_a_craft_they_bought(): void
    {
        $this->buy(Order::factory()->paid());
        $this->actingAs($this->user);
        $this->getJson('/api/v1/products/scarf')->assertJsonPath('data.can_review', true)->assertJsonPath('data.my_review', null);

        $this->postJson(self::REVIEWS, ['rating' => 5, 'comment' => 'とても暖かいです。'])->assertCreated()
            ->assertJson(['data' => ['rating' => 5, 'comment' => 'とても暖かいです。', 'author' => 'H. S.', 'is_mine' => true]]);

        $this->getJson('/api/v1/products/scarf')->assertJsonPath('data.can_review', false)
            ->assertJsonPath('data.my_review.rating', 5)
            ->assertJsonPath('data.my_review.author', 'H. S.')
            ->assertJsonPath('data.my_review.is_mine', true);
        // Only for the one who wrote it
        $this->actingAs(User::factory()->create())->getJson('/api/v1/products/scarf')->assertJsonPath('data.my_review', null);
        $this->actingAs($this->user);
        $this->postJson(self::REVIEWS, ['rating' => 1])->assertConflict()
            ->assertJsonPath('message', 'You have reviewed this craft already. You can change your review.');
        $this->assertSame(1, Review::count());
    }

    public function test_only_a_buyer_can_review(): void
    {
        $this->postJson(self::REVIEWS, ['rating' => 5])->assertUnauthorized();

        // Not paid yet, paid back, and bought by somebody else
        $this->buy(Order::factory());
        $this->buy(Order::factory()->refunded());
        $this->buy(Order::factory()->shipped(), User::factory()->create());
        // Bought something else
        $order = Order::factory()->paid()->for($this->user)->create();
        $this->addItem($order, Product::factory()->create());

        $this->actingAs($this->user);
        $this->getJson('/api/v1/products/scarf')->assertJsonPath('data.can_review', false);
        $this->postJson(self::REVIEWS, ['rating' => 5])->assertConflict()
            ->assertJsonPath('message', 'Only customers who bought this craft can review it.');

        $this->buy(Order::factory()->shipped());
        $this->postJson(self::REVIEWS, ['rating' => 5])->assertCreated()->assertJsonPath('data.comment', null);
    }

    public function test_wrong_values_are_refused(): void
    {
        $this->buy(Order::factory()->paid());
        $this->actingAs($this->user);

        foreach ([null, 0, 6, 4.5, 'good'] as $rating) {
            $this->postJson(self::REVIEWS, ['rating' => $rating])->assertJsonValidationErrors(['rating']);
        }

        $this->postJson(self::REVIEWS, ['rating' => 5, 'comment' => str_repeat('あ', 1001)])->assertJsonValidationErrors(['comment']);
        // Nobody can write in the name of somebody else
        $other = User::factory()->create();
        $this->postJson(self::REVIEWS, ['rating' => 5, 'user_id' => $other->id])->assertCreated();
        $this->assertSame($this->user->id, Review::sole()->user_id);
    }

    public function test_everybody_can_read_the_reviews(): void
    {
        $old = Review::factory()->for($this->product)->for(User::factory()->create(['name' => '佐藤　花']))->create(['rating' => 2]);
        $new = Review::factory()->for($this->product)->for($this->user)->create(['rating' => 5]);
        Review::factory()->create();

        $response = $this->getJson(self::REVIEWS)->assertOk()
            ->assertJsonPath('data.*.id', [$new->id, $old->id])
            ->assertJsonPath('data.*.author', ['H. S.', '佐. 花.'])
            ->assertJsonPath('data.*.is_mine', [false, false])
            ->assertJsonPath('meta.total', 2);
        // Neither a whole name nor an email is public
        $this->assertStringNotContainsString('Sato', (string) $response->getContent());
        $this->assertStringNotContainsString('@', (string) $response->getContent());

        $this->getJson(self::REVIEWS.'?rating=2')->assertJsonPath('data.*.id', [$old->id]);
        $this->actingAs($this->user)->getJson(self::REVIEWS)->assertJsonPath('data.*.is_mine', [true, false]);

        $this->product->update(['is_published' => false]);
        $this->getJson(self::REVIEWS)->assertNotFound();
    }

    public function test_a_craft_shows_its_average_stars(): void
    {
        foreach ([5, 4, 4] as $rating) {
            Review::factory()->for($this->product)->create(['rating' => $rating]);
        }
        Product::factory()->create(['slug' => 'new']);

        foreach (['/api/v1/products/scarf' => 'data', '/api/v1/products?sort=created_at' => 'data.0'] as $address => $path) {
            $this->getJson($address)->assertJsonPath("$path.rating", 4.3)->assertJsonPath("$path.reviews_count", 3);
        }

        $this->getJson('/api/v1/products/new')
            ->assertJsonPath('data.rating', null)
            ->assertJsonPath('data.reviews_count', 0)
            ->assertJsonPath('data.can_review', null)
            ->assertJsonPath('data.my_review', null);
    }

    public function test_a_customer_changes_and_deletes_only_their_own_review(): void
    {
        $mine = Review::factory()->for($this->product)->for($this->user)->create();
        $other = Review::factory()->for($this->product)->create();
        $this->actingAs($this->user);

        $this->patchJson("/api/v1/reviews/$mine->id", ['rating' => 2])->assertOk()
            ->assertJsonPath('data.rating', 2)
            ->assertJsonPath('data.comment', 'Made with care.');
        $this->patchJson("/api/v1/reviews/$mine->id", ['comment' => null])->assertOk()->assertJsonPath('data.comment', null);
        $this->patchJson("/api/v1/reviews/$other->id", ['rating' => 1])->assertNotFound();
        $this->deleteJson("/api/v1/reviews/$other->id")->assertNotFound();
        $this->deleteJson("/api/v1/reviews/$mine->id")->assertNoContent();

        $this->assertModelMissing($mine);
        $this->assertSame(4, $other->refresh()->rating);
    }

    public function test_the_admin_sees_and_deletes_reviews(): void
    {
        $bad = Review::factory()->for($this->product)->for($this->user)->create(['rating' => 1]);
        Review::factory()->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->getJson('/api/v1/admin/reviews')->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/admin/reviews?rating=1')
            ->assertJsonPath('data.*.id', [$bad->id])
            ->assertJsonPath('data.0.customer.email', $this->user->email)
            ->assertJsonPath('data.0.product.name', 'Test craft');

        $this->deleteJson("/api/v1/admin/reviews/$bad->id")->assertNoContent();
        $this->assertModelMissing($bad);
        $this->deleteJson("/api/v1/admin/reviews/$bad->id")->assertNotFound();
    }

    private function buy(OrderFactory $order, ?User $user = null): void
    {
        $this->addItem($order->for($user ?? $this->user)->create(), $this->product);
    }

    private function addItem(Order $order, Product $product): void
    {
        $order->items()->create([
            'product_id' => $product->id, 'name_en' => 'A', 'name_ja' => 'A', 'unit_price' => 1000, 'quantity' => 1,
        ]);
    }
}
