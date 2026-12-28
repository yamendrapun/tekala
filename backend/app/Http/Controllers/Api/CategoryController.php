<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::query()
            /** @param Builder<Product> $query */
            ->withCount(['products' => fn (Builder $query) => $query->where('is_published', true)])
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        return CategoryResource::collection($categories);
    }
}
