<?php

namespace Tests\Feature;

use App\Actions\Orders\PlaceOrder;
use App\Actions\Stock\ChangeStock;
use App\Enums\StockReason;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductIdea;
use App\Models\Review;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Vote;
use App\Support\Totals;
use Database\Seeders\DemoActivitySeeder;
use Database\Seeders\ProductIdeaSeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DemoResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([ProductSeeder::class, ProductIdeaSeeder::class]);
    }

    public function test_the_made_up_customers_leave_a_shop_that_makes_sense(): void
    {
        Mail::fake();
        $this->seed(DemoActivitySeeder::class);
        $this->seed(DemoActivitySeeder::class);

        $this->assertSame([6, 11, 15, 17], [User::count(), Order::count(), Review::count(), Vote::count()]);
        $this->assertSame(0, Review::where('created_at', '>', now())->count());
        $this->assertStockMatchesHistory();
        Mail::assertNothingOutgoing();

        foreach (Order::with('items')->get() as $order) {
            $this->assertSame($order->total, new Totals((int) $order->items->sum(fn ($item) => $item->unit_price * $item->quantity))->total);
        }
    }

    public function test_the_reset_deletes_what_visitors_left(): void
    {
        config(['shop.demo' => true]);
        $demoCustomer = User::factory()->create(['email' => 'customer@example.com']);
        $demoAdmin = User::factory()->admin()->create(['email' => 'admin@example.com']);
        $owner = User::factory()->admin()->create(['email' => 'owner@example.org']);
        Address::factory()->for($demoCustomer)->create();
        $this->seed(DemoActivitySeeder::class);
        $stock = Product::pluck('stock', 'id')->all();

        $visitor = User::factory()->create(['email' => 'visitor@example.org']);
        $bowl = Product::where('slug', 'tea-bowl')->firstOrFail();
        foreach ([$visitor, $demoCustomer] as $user) {
            app(PlaceOrder::class)->handle($user, Address::factory()->for($visitor)->create(), [$bowl->id => 1], new Totals($bowl->price)->total);
            Review::factory()->for($user)->for($bowl)->create(['comment' => 'Something rude']);
            ProductIdea::firstOrFail()->votes()->create(['user_id' => $user->id]);
        }

        $this->artisan('demo:reset')->assertSuccessful();

        $this->assertDatabaseMissing('users', ['email' => 'visitor@example.org']);
        $this->assertDatabaseMissing('reviews', ['comment' => 'Something rude']);
        $this->assertModelExists($demoCustomer);
        $this->assertModelExists($demoAdmin);
        $this->assertModelExists($owner);
        $this->assertSame(1, $demoCustomer->addresses()->count());
        $this->assertSame([9, 11, 15, 17], [User::count(), Order::count(), Review::count(), Vote::count()]);
        $this->assertSame($stock, Product::pluck('stock', 'id')->all());
        $this->assertStockMatchesHistory();
    }

    public function test_changes_by_the_owner_stay(): void
    {
        config(['shop.demo' => true]);
        $shawl = Product::where('slug', 'wool-shawl')->firstOrFail();
        app(ChangeStock::class)->handle($shawl, 4, StockReason::Restock);
        // Ordered by a made-up customer, but hidden or sold out since
        Product::where('slug', 'glass-bead-necklace')->update(['is_published' => false]);
        $bowl = Product::where('slug', 'tea-bowl')->firstOrFail();
        app(ChangeStock::class)->handle($bowl, -$bowl->stock, StockReason::Correction);

        $this->artisan('demo:reset')->assertSuccessful();

        $this->assertSame(7, $shawl->refresh()->stock);
        $this->assertSame(0, $bowl->refresh()->stock);
        $this->assertStockMatchesHistory();
    }

    public function test_a_real_shop_is_never_emptied(): void
    {
        config(['shop.demo' => false]);
        Order::factory()->create();

        $this->artisan('demo:reset')->assertFailed();

        $this->assertSame([1, 1], [Order::count(), User::count()]);
    }

    public function test_it_only_runs_by_itself_in_the_live_demo(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->firstOrFail(fn (Event $event): bool => str_contains((string) $event->command, 'demo:reset'));

        $this->assertSame(['0 4 * * *', 'Asia/Tokyo'], [$event->expression, $event->timezone]);
        config(['shop.demo' => false]);
        $this->assertFalse($event->filtersPass($this->app));
        config(['shop.demo' => true]);
        $this->assertTrue($event->filtersPass($this->app));
    }

    private function assertStockMatchesHistory(): void
    {
        foreach (Product::all() as $product) {
            $this->assertSame($product->stock, (int) StockMovement::where('product_id', $product->id)->sum('change'), $product->slug);
        }
    }
}
