<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Stock\CorrectStock;
use App\Enums\StockReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeStockRequest;
use App\Http\Requests\PaginatedRequest;
use App\Http\Resources\Admin\AdminProductResource;
use App\Http\Resources\Admin\StockMovementResource;
use App\Http\Resources\PaginatedCollection;
use App\Models\Product;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

class StockController extends Controller
{
    public function index(PaginatedRequest $request, int $id): PaginatedCollection
    {
        $movements = Product::findOrFail($id)
            ->stockMovements()
            ->with(['order', 'user'])
            ->latest('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return new PaginatedCollection($movements, StockMovementResource::class);
    }

    public function store(ChangeStockRequest $request, #[CurrentUser] User $admin, int $id, CorrectStock $correctStock): AdminProductResource
    {
        $product = $correctStock->handle(
            $admin,
            $id,
            $request->integer('change'),
            StockReason::from($request->string('reason')->value()),
        );

        return new AdminProductResource($product->load(['category', 'images']));
    }
}
