<?php

namespace Tests\Feature\Admin;

use App\Enums\IdeaStatus;
use App\Jobs\NotifyVoters;
use App\Mail\IdeaArrived;
use App\Models\Product;
use App\Models\ProductIdea;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminProductIdeaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_the_admin_adds_changes_and_deletes_an_idea(): void
    {
        $idea = [
            'name_en' => 'Wind chime', 'name_ja' => '風鈴', 'description_en' => 'Of glass.', 'description_ja' => 'ガラス製です。',
            'origin' => 'japan',
        ];

        $id = $this->postJson('/api/v1/admin/product-ideas', $idea)->assertCreated()
            ->assertJson(['data' => [...$idea, 'status' => 'open', 'votes_count' => 0, 'product_id' => null]])
            ->json('data.id');

        $this->patchJson("/api/v1/admin/product-ideas/$id", ['status' => 'planned'])->assertOk()->assertJsonPath('data.status', 'planned');
        $this->getJson("/api/v1/admin/product-ideas/$id")->assertOk()->assertJsonPath('data.name_ja', '風鈴');

        ProductIdea::findOrFail($id)->votes()->create(['user_id' => User::factory()->create()->id]);
        $this->deleteJson("/api/v1/admin/product-ideas/$id")->assertNoContent();
        $this->assertSame(0, Vote::count());
        $this->getJson("/api/v1/admin/product-ideas/$id")->assertNotFound();
    }

    public function test_the_list_has_every_status(): void
    {
        foreach (IdeaStatus::cases() as $status) {
            ProductIdea::factory()->create(['status' => $status]);
        }

        $this->getJson('/api/v1/admin/product-ideas')->assertOk()->assertJsonPath('meta.total', 3);
        $this->getJson('/api/v1/admin/product-ideas?status=planned')->assertJsonPath('data.*.status', ['planned']);
    }

    public function test_wrong_values_are_refused(): void
    {
        $product = Product::factory()->create();
        $running = ProductIdea::factory()->for($product)->create();

        $this->postJson('/api/v1/admin/product-ideas', ['status' => 'in_shop', 'product_id' => $product->id])->assertJsonValidationErrors([
            'name_en', 'name_ja', 'description_en', 'description_ja', 'origin', 'status', 'product_id',
        ]);
        $this->patchJson("/api/v1/admin/product-ideas/$running->id", ['product_id' => 999999])->assertJsonValidationErrors(['product_id']);
        $this->patchJson("/api/v1/admin/product-ideas/$running->id", ['product_id' => $product->id])->assertOk();
    }

    public function test_voters_get_one_email_when_the_craft_arrives(): void
    {
        $hana = User::factory()->create(['locale' => 'ja']);
        $bina = User::factory()->create();
        $idea = ProductIdea::factory()->votedBy($hana, $bina)->create();
        $product = Product::factory()->create(['slug' => 'chime']);

        $this->patchJson("/api/v1/admin/product-ideas/$idea->id", ['status' => 'in_shop', 'product_id' => $product->id])
            ->assertOk()->assertJsonPath('data.status', 'in_shop');

        Mail::assertQueuedCount(2);
        Mail::assertQueued(IdeaArrived::class, fn (IdeaArrived $mail): bool => $mail->hasTo($hana->email) && $mail->locale === 'ja');
        $this->assertSame(0, Vote::whereNull('notified_at')->count());

        // Neither a second click nor a second run of the job sends it again
        $this->patchJson("/api/v1/admin/product-ideas/$idea->id", ['status' => 'in_shop', 'name_en' => 'New name'])->assertOk();
        (new NotifyVoters($idea->refresh()))->handle();
        Mail::assertQueuedCount(2);

        foreach ([['status' => 'open'], ['product_id' => null]] as $change) {
            $this->patchJson("/api/v1/admin/product-ideas/$idea->id", $change)->assertConflict();
        }
    }

    public function test_an_idea_needs_a_craft_that_can_be_bought(): void
    {
        $idea = ProductIdea::factory()->votedBy(User::factory()->create())->create();
        $crafts = [
            null,
            Product::factory()->soldOut()->create()->id,
            Product::factory()->hidden()->create()->id,
        ];

        foreach ($crafts as $productId) {
            $this->patchJson("/api/v1/admin/product-ideas/$idea->id", ['status' => 'in_shop', 'product_id' => $productId])->assertConflict()
                ->assertJsonPath('message', 'Please link a craft first that is visible in the shop and in stock.');
        }

        $this->assertSame(IdeaStatus::Open, $idea->refresh()->status);
        $this->assertNull($idea->product_id);
        Mail::assertNothingQueued();
    }

    public function test_the_email(): void
    {
        $idea = ProductIdea::factory()->for(Product::factory()->create(['slug' => 'chime']))->create(['name_ja' => '風鈴']);

        (new IdeaArrived($idea))->locale('ja')
            ->assertHasSubject('「風鈴」が入荷しました')
            ->assertSeeInHtml(config('app.url').'/products/chime');
    }
}
