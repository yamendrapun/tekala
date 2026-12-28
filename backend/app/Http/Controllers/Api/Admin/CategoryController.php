<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCategoryRequest;
use App\Http\Resources\Admin\AdminCategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return AdminCategoryResource::collection(
            Category::withCount('products')->orderBy('position')->orderBy('id')->get(),
        );
    }

    public function store(SaveCategoryRequest $request): JsonResponse
    {
        // refresh() also gets the position, which the database fills in
        $category = Category::create($request->validated())->refresh();

        return AdminCategoryResource::make($category->loadCount('products'))->response()->setStatusCode(201);
    }

    public function update(SaveCategoryRequest $request, int $id): AdminCategoryResource
    {
        $category = Category::findOrFail($id);
        $category->update($request->validated());

        return new AdminCategoryResource($category->loadCount('products'));
    }

    public function destroy(int $id): Response
    {
        $category = Category::findOrFail($id);

        abort_if($category->products()->exists(), 409, __('shop.category_in_use'));
        $category->delete();

        return response()->noContent();
    }
}
