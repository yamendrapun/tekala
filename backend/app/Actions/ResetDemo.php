<?php

namespace App\Actions;

use App\Enums\StockReason;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Vote;
use Database\Seeders\DemoActivitySeeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class ResetDemo
{
    public function __construct(private readonly DemoActivitySeeder $activity) {}

    /**
     * Deletes everything that visitors of the live demo left, and starts again with the
     * made-up customers. Crafts, ideas, the demo accounts and all admins stay.
     *
     * @return array{accounts: int, orders: int, reviews: int, votes: int} How many were deleted
     */
    public function handle(): array
    {
        // In a real shop, this would delete the customers
        if (! config()->boolean('shop.demo')) {
            throw new LogicException('Only for the live demo. DEMO_MODE is off.');
        }

        // All or nothing, so that a visitor never sees an empty shop
        return DB::transaction(function (): array {
            $this->returnStock();

            $deleted = [
                'orders' => Order::query()->delete(),
                'reviews' => Review::query()->delete(),
                'votes' => Vote::query()->delete(),
                // The database deletes their addresses and logins too
                'accounts' => User::query()
                    ->where('is_admin', false)
                    ->whereNotIn('email', config()->array('shop.demo_accounts'))
                    ->delete(),
            ];
            // Emails that still wait or could not be sent hold addresses of visitors
            foreach (['password_reset_tokens', 'jobs', 'failed_jobs'] as $table) {
                DB::table($table)->delete();
            }

            $this->activity->run();

            return $deleted;
        }, attempts: 3);
    }

    /**
     * Takes the orders out of the stock and out of its history. Deliveries and corrections by
     * the owner stay. This is the one exception to the rule that only ChangeStock changes it.
     */
    private function returnStock(): void
    {
        $byOrders = StockMovement::query()->whereIn('reason', [StockReason::Order, StockReason::Cancelled]);

        // Locked in the same way as in PlaceOrder, so that nobody orders at the same moment
        foreach (Product::query()->orderBy('id')->lockForUpdate()->get() as $product) {
            $product->decrement('stock', (int) $byOrders->clone()->where('product_id', $product->id)->sum('change'));
        }

        $byOrders->delete();
    }
}
