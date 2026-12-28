<?php

namespace App\Actions\Stock;

use App\Enums\StockReason;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ChangeStock
{
    /**
     * The only place that changes a stock number, so that the history always explains it.
     *
     * @param  int  $change  Such as -2 for a sale or 10 for a delivery
     * @param  User|null  $user  The admin who changed it by hand
     */
    public function handle(Product $product, int $change, StockReason $reason, ?Order $order = null, ?User $user = null): void
    {
        DB::transaction(function () use ($product, $change, $reason, $order, $user): void {
            // Adds in the database and not in PHP, so that no other change gets lost.
            // The database refuses a number below 0.
            $product->increment('stock', $change);

            $product->stockMovements()->create([
                'order_id' => $order?->id,
                'user_id' => $user?->id,
                'change' => $change,
                'reason' => $reason,
            ]);
        });
    }
}
