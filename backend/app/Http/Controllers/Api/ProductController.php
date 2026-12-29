<?php

namespace App\Http\Controllers\Api;

use App\Actions\Products\ListProducts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Products\ListProductsRequest;
use App\Http\Resources\PaginatedCollection;
use App\Http\Resources\ProductDetailResource;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(ListProductsRequest $request, ListProducts $listProducts): PaginatedCollection
    {
        $products = $listProducts->handle($request->validated(), $request->perPage());

        return new PaginatedCollection($products, ProductResource::class);
    }

    public function show(Request $request, string $slug): ProductDetailResource
    {
        $user = $request->user();

        // A hidden craft gives 404, the same as one that doesn't exist
        $product = Product::published()
            ->withRating()
            ->with(['category', 'images', 'openIdea' => fn (Relation $query) => $query->withVotes($user)->with('product')])
            ->where('slug', $slug)
            ->firstOrFail();

        // The website shows the form for a review only to somebody who can send it
        $myReview = $user?->reviews()->where('product_id', $product->id)->first()?->setRelation('user', $user);
        $canReview = $user === null ? null : $myReview === null && $product->wasBoughtBy($user);

        return new ProductDetailResource($product, $canReview, $myReview);
    }
}
