<?php

namespace App\Actions\Stock;

use App\Enums\StockReason;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CorrectStock
{
    public function __construct(private readonly ChangeStock $changeStock) {}

    /**
     * An admin changes the stock by hand, for example after a delivery.
     *
     * @throws ConflictHttpException When less than nothing would be left
     */
    public function handle(User $admin, int $productId, int $change, StockReason $reason): Product
    {
        return DB::transaction(function () use ($admin, $productId, $change, $reason): Product {
            // Locked, because a customer may buy the craft at the same moment
            $product = Product::query()->lockForUpdate()->findOrFail($productId);

            if ($product->stock + $change < 0) {
                throw new ConflictHttpException(__('shop.stock_below_zero', ['stock' => $product->stock]));
            }

            $this->changeStock->handle($product, $change, $reason, user: $admin);

            return $product;
        });
    }
}
