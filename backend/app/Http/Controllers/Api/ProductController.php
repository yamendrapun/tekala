<?php

namespace App\Http\Controllers\Api;

use App\Actions\Products\ListProducts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Products\ListProductsRequest;
use App\Http\Resources\PaginatedCollection;
use App\Http\Resources\ProductDetailResource;
use App\Http\Resources\ProductResource;
use App\Models\Product;

class ProductController extends Controller
{
    public function index(ListProductsRequest $request, ListProducts $listProducts): PaginatedCollection
    {
        $products = $listProducts->handle($request->validated(), $request->perPage());

        return new PaginatedCollection($products, ProductResource::class);
    }

    public function show(string $slug): ProductDetailResource
    {
        // A hidden craft gives 404, the same as one that doesn't exist
        $product = Product::published()
            ->with(['category', 'images', 'openIdea'])
            ->where('slug', $slug)
            ->firstOrFail();

        return new ProductDetailResource($product);
    }
}
