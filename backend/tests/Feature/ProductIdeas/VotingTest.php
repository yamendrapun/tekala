<?php

namespace Tests\Feature\ProductIdeas;

use App\Enums\IdeaStatus;
use App\Models\Product;
use App\Models\ProductIdea;
use App\Models\User;
use App\Models\Vote;
use Database\Seeders\ProductIdeaSeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VotingTest extends TestCase
{
    use RefreshDatabase;

    public function test_everybody_sees_the_ideas_with_the_most_votes_first(): void
    {
        [$hana, $bina] = User::factory()->count(2)->create();
        $few = ProductIdea::factory()->votedBy($hana)->create();
        $many = ProductIdea::factory()->votedBy($hana, $bina)->create(['status' => IdeaStatus::Planned, 'name_ja' => '風鈴']);
        $arrived = ProductIdea::factory()->create(['status' => IdeaStatus::InShop]);

        $this->getJson('/api/v1/product-ideas', ['Accept-Language' => 'ja'])->assertOk()
            ->assertJsonPath('data.*.id', [$many->id, $few->id])
            ->assertJsonPath('data.0', [
                'id' => $many->id, 'name' => '風鈴', 'description' => 'テスト用です。', 'origin' => 'nepal', 'image' => null, 'status' => 'planned',
                'votes_count' => 2, 'has_voted' => null, 'product_slug' => null,
            ])
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/v1/product-ideas?status=in_shop')->assertJsonPath('data.*.id', [$arrived->id]);
        $this->getJson('/api/v1/product-ideas?sort=votes')->assertJsonPath('data.*.id', [$few->id, $many->id]);
        $this->getJson('/api/v1/product-ideas?per_page=1&page=2')->assertJsonPath('data.*.id', [$few->id]);
        $this->getJson('/api/v1/product-ideas?status=lost&sort=name')->assertJsonValidationErrors(['status', 'sort']);
    }

    public function test_a_customer_sees_their_own_votes(): void
    {
        [$hana, $bina] = User::factory()->count(2)->create();
        $mine = ProductIdea::factory()->votedBy($hana, $bina)->create();
        $other = ProductIdea::factory()->votedBy($bina)->create();
        $token = $this->postJson('/api/v1/auth/login', ['email' => $hana->email, 'password' => 'password'])->json('data.access_token');
        $this->forgetLogin();

        $this->withToken($token)->getJson('/api/v1/product-ideas')
            ->assertJsonPath('data.*.id', [$mine->id, $other->id])
            ->assertJsonPath('data.*.has_voted', [true, false]);

        // A broken token is the same as none, because the list is for everybody
        $this->forgetLogin();
        $this->withToken('broken')->getJson('/api/v1/product-ideas')->assertOk()->assertJsonPath('data.0.has_voted', null);
    }

    public function test_a_vote_counts_once(): void
    {
        $idea = ProductIdea::factory()->votedBy(User::factory()->create())->create();
        $this->actingAs(User::factory()->create());
        $address = "/api/v1/product-ideas/$idea->id/vote";

        foreach ([1, 2] as $ignored) {
            $this->putJson($address)->assertOk()->assertJsonPath('data.votes_count', 2)->assertJsonPath('data.has_voted', true);
        }

        foreach ([1, 2] as $ignored) {
            $this->deleteJson($address)->assertOk()->assertJsonPath('data.votes_count', 1)->assertJsonPath('data.has_voted', false);
        }
    }

    public function test_voting_needs_a_login_and_a_running_vote(): void
    {
        $user = User::factory()->create();
        $idea = ProductIdea::factory()->votedBy($user)->create(['status' => IdeaStatus::InShop]);

        $this->putJson("/api/v1/product-ideas/$idea->id/vote")->assertUnauthorized();

        $this->actingAs($user);
        $this->putJson("/api/v1/product-ideas/$idea->id/vote")->assertConflict()
            ->assertJsonPath('message', 'This craft is in the shop already. Voting is over.');
        $this->deleteJson("/api/v1/product-ideas/$idea->id/vote")->assertConflict();
        $this->putJson('/api/v1/product-ideas/999999/vote')->assertNotFound();
        $this->assertSame(1, Vote::count());
    }

    public function test_a_sold_out_craft_leads_to_its_vote(): void
    {
        $product = Product::factory()->soldOut()->create(['slug' => 'jug']);
        ProductIdea::factory()->for($product)->create(['status' => IdeaStatus::InShop]);
        $this->getJson('/api/v1/products/jug')->assertOk()->assertJsonPath('data.product_idea', null);

        $idea = ProductIdea::factory()->for($product)->create();
        $this->getJson('/api/v1/products/jug')->assertJsonPath('data.product_idea.id', $idea->id)
            ->assertJsonPath('data.product_idea.votes_count', 0)
            ->assertJsonPath('data.product_idea.has_voted', null);

        $this->actingAs(User::factory()->create())->putJson("/api/v1/product-ideas/$idea->id/vote")->assertOk();
        $this->getJson('/api/v1/products/jug')->assertJsonPath('data.product_idea.votes_count', 1)
            ->assertJsonPath('data.product_idea.has_voted', true);
        $this->getJson('/api/v1/product-ideas')->assertJsonPath('data.0.product_slug', 'jug');

        // The shop must not show that a hidden craft exists
        $product->update(['is_published' => false]);
        $this->getJson('/api/v1/product-ideas')->assertJsonPath('data.0.product_slug', null);
    }

    public function test_the_demo_ideas_can_be_added_twice(): void
    {
        $this->seed([ProductSeeder::class, ProductIdeaSeeder::class]);
        $this->seed(ProductIdeaSeeder::class);

        $this->assertSame(6, ProductIdea::count());
        $this->assertSame(2, ProductIdea::whereHas('product', fn ($query) => $query->where('stock', 0))->count());
    }
}
