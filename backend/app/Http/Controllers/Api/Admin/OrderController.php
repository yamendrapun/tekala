<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Orders\CancelOrder;
use App\Actions\Orders\RefundOrder;
use App\Actions\Orders\ShipOrder;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListAdminOrdersRequest;
use App\Http\Resources\Admin\AdminOrderDetailResource;
use App\Http\Resources\Admin\AdminOrderResource;
use App\Http\Resources\PaginatedCollection;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;

class OrderController extends Controller
{
    public function index(ListAdminOrdersRequest $request): PaginatedCollection
    {
        $orders = Order::query()
            ->with(['items', 'user'])
            ->when($request->validated('status'), fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($request->validated('search'), function (Builder $query, string $search) use ($request): void {
                // % and _ mean "anything" in SQL, but not to a person
                $pattern = '%'.addcslashes($search, '%_\\').'%';

                // A search for hidden names and emails would give them away letter by letter
                if ($request->user()?->isDemo()) {
                    $query->where('number', 'like', $pattern);

                    return;
                }

                $query->where(fn (Builder $query) => $query
                    ->whereAny(['number', 'ship_name'], 'like', $pattern)
                    ->orWhereRelation('user', 'email', 'like', $pattern));
            })
            ->latest('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return new PaginatedCollection($orders, AdminOrderResource::class);
    }

    public function show(string $number): AdminOrderDetailResource
    {
        return new AdminOrderDetailResource($this->find($number));
    }

    public function ship(string $number, ShipOrder $shipOrder): AdminOrderDetailResource
    {
        abort_unless($shipOrder->handle($this->find($number)), 409, __('shop.cannot_ship'));

        return $this->show($number);
    }

    /**
     * An unpaid order is only cancelled. For a paid one, the money goes back too.
     */
    public function cancel(string $number, CancelOrder $cancelOrder, RefundOrder $refundOrder): AdminOrderDetailResource
    {
        $order = $this->find($number);

        $isCancelled = $order->status === OrderStatus::Paid
            ? $refundOrder->handle($order)
            : $cancelOrder->handle($order);

        abort_unless($isCancelled, 409, __('shop.cannot_cancel'));

        return $this->show($number);
    }

    private function find(string $number): Order
    {
        return Order::with(['items', 'user'])->where('number', $number)->firstOrFail();
    }
}
