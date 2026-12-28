<?php

namespace App\Actions\Products;

use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DeleteProduct
{
    /**
     * Only for a craft that nobody has ordered, such as one made by mistake. Deleting
     * another one would also delete its stock history. It can be hidden instead.
     *
     * @throws ConflictHttpException
     */
    public function handle(int $productId): void
    {
        DB::transaction(function () use ($productId): void {
            // Locked in the same way as in PlaceOrder, so that nobody orders it right now
            $product = Product::query()->lockForUpdate()->findOrFail($productId);

            if (OrderItem::where('product_id', $product->id)->exists()) {
                throw new ConflictHttpException(__('shop.product_was_ordered'));
            }

            $product->delete();
        });
    }
}
