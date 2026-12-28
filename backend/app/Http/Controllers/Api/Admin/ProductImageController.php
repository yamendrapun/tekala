<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Products\AddProductImage;
use App\Actions\Products\UpdateProductImage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AddProductImageRequest;
use App\Http\Requests\Admin\UpdateProductImageRequest;
use App\Http\Resources\Admin\AdminProductImageResource;
use App\Models\ProductImage;
use App\Services\PictureStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ProductImageController extends Controller
{
    public function store(AddProductImageRequest $request, int $id, AddProductImage $addImage): JsonResponse
    {
        $image = $addImage->handle($id, $request->file('image'), $request->safe(['alt_en', 'alt_ja']));

        return AdminProductImageResource::make($image)->response()->setStatusCode(201);
    }

    public function update(UpdateProductImageRequest $request, int $id, UpdateProductImage $updateImage): AdminProductImageResource
    {
        return new AdminProductImageResource($updateImage->handle($id, $request->validated()));
    }

    public function destroy(int $id, PictureStore $pictures): Response
    {
        $image = ProductImage::findOrFail($id);
        $image->delete();
        // Last, so that the database never names a file that is gone
        $pictures->delete($image->path);

        return response()->noContent();
    }
}
