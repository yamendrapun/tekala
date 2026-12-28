<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\AdminProductResource;
use App\Models\Order;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class OverviewController extends Controller
{
    private const int LOW_STOCK_SHOWN = 10;

    /**
     * Sales, and what needs attention.
     */
    public function __invoke(): JsonResponse
    {
        $today = CarbonImmutable::today(config()->string('shop.timezone'));

        $lowStock = Product::published()
            ->with(['category', 'images'])
            ->where('stock', '<=', config()->integer('shop.low_stock'))
            ->orderBy('stock')
            ->orderBy('id')
            ->limit(self::LOW_STOCK_SHOWN)
            ->get();

        return response()->json(['data' => [
            'sales' => [
                'today' => $this->salesSince($today),
                // Today and the 29 days before
                'last_30_days' => $this->salesSince($today->subDays(29)),
            ],
            'orders_to_ship' => Order::where('status', OrderStatus::Paid)->count(),
            'low_stock' => AdminProductResource::collection($lowStock),
        ]]);
    }

    /** @return array{orders: int, total: int} Without the orders that were paid back */
    private function salesSince(CarbonImmutable $start): array
    {
        $orders = Order::query()->where('paid_at', '>=', $start->utc())->whereNull('refunded_at');

        return [
            'orders' => $orders->count(),
            'total' => (int) $orders->sum('total'),
        ];
    }
}
