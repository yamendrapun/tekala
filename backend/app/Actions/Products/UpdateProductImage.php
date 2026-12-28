<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UpdateProductImage
{
    /**
     * @param  array<string, mixed>  $changes  Already checked by UpdateProductImageRequest
     */
    public function handle(int $imageId, array $changes): ProductImage
    {
        return DB::transaction(function () use ($imageId, $changes): ProductImage {
            $image = ProductImage::findOrFail($imageId);
            // Locked, because a new position moves the other pictures too
            $product = Product::query()->lockForUpdate()->findOrFail($image->product_id);
            $image->update(Arr::except($changes, 'position'));

            if (isset($changes['position'])) {
                $order = $product->images()->whereKeyNot($imageId)->pluck('id')->all();
                array_splice($order, $changes['position'] - 1, 0, [$imageId]);

                foreach ($order as $index => $id) {
                    ProductImage::whereKey($id)->update(['position' => $index + 1]);
                }
            }

            return $image->refresh();
        });
    }
}
