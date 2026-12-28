<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Products\DeleteProduct;
use App\Actions\Products\ListProducts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListAdminProductsRequest;
use App\Http\Requests\Admin\SaveProductRequest;
use App\Http\Resources\Admin\AdminProductResource;
use App\Http\Resources\PaginatedCollection;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Finds products by id and not by slug, because the admin can change the slug.
 */
class ProductController extends Controller
{
    public function index(ListAdminProductsRequest $request, ListProducts $listProducts): PaginatedCollection
    {
        $products = $listProducts->handle($request->validated(), $request->perPage(), includeHidden: true);

        return new PaginatedCollection($products, AdminProductResource::class);
    }

    public function show(int $id): AdminProductResource
    {
        return new AdminProductResource(Product::with(['category', 'images'])->findOrFail($id));
    }

    public function store(SaveProductRequest $request): JsonResponse
    {
        // refresh() also gets what the database fills in, such as a stock of 0
        $product = Product::create($request->validated())->refresh();

        return AdminProductResource::make($product->load(['category', 'images']))->response()->setStatusCode(201);
    }

    public function update(SaveProductRequest $request, int $id): AdminProductResource
    {
        $product = Product::findOrFail($id);
        $product->update($request->validated());

        return new AdminProductResource($product->load(['category', 'images']));
    }

    public function destroy(int $id, DeleteProduct $deleteProduct): Response
    {
        $deleteProduct->handle($id);

        return response()->noContent();
    }
}
