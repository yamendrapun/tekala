<?php

namespace App\Actions\Stock;

use App\Enums\StockReason;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class ChangeStock
{
    /**
     * The only place that changes a stock number, so that the history always explains it.
     *
     * @param  int  $change  Such as -2 for a sale or 10 for a delivery
     */
    public function handle(Product $product, int $change, StockReason $reason, ?Order $order = null): void
    {
        DB::transaction(function () use ($product, $change, $reason, $order): void {
            // Adds in the database and not in PHP, so that no other change gets lost.
            // The database refuses a number below 0.
            $product->increment('stock', $change);

            $product->stockMovements()->create([
                'order_id' => $order?->id,
                'change' => $change,
                'reason' => $reason,
            ]);
        });
    }
}
