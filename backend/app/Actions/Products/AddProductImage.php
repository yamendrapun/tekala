<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\PictureStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Throwable;

class AddProductImage
{
    public function __construct(private readonly PictureStore $pictures) {}

    /**
     * The new picture comes last. The first one of a craft is its main picture.
     *
     * @param  array<string, mixed>  $texts  alt_en and alt_ja
     *
     * @throws ConflictHttpException
     * @throws ValidationException
     */
    public function handle(int $productId, UploadedFile $file, array $texts): ProductImage
    {
        Product::findOrFail($productId);

        // Before the transaction, because this takes a moment and would keep customers waiting
        $path = $this->pictures->save($file->getPathname(), 'products')
            ?? throw ValidationException::withMessages(['image' => __('shop.picture_unreadable')]);

        try {
            return DB::transaction(function () use ($productId, $path, $texts): ProductImage {
                // Locked, so that two uploads don't get the same position
                $product = Product::query()->lockForUpdate()->findOrFail($productId);

                if ($product->images()->count() >= config()->integer('shop.max_images')) {
                    throw new ConflictHttpException(__('shop.too_many_images'));
                }

                return $product->images()->create([
                    ...$texts,
                    'path' => $path,
                    'position' => (int) $product->images()->max('position') + 1,
                ]);
            });
        } catch (Throwable $error) {
            $this->pictures->delete($path);

            throw $error;
        }
    }
}
