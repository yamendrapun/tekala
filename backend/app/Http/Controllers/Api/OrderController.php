<?php

namespace App\Http\Controllers\Api;

use App\Actions\Orders\CancelOrder;
use App\Actions\Orders\PlaceOrder;
use App\Actions\Orders\StartPayment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\PlaceOrderRequest;
use App\Http\Requests\PaginatedRequest;
use App\Http\Resources\OrderDetailResource;
use App\Http\Resources\OrderResource;
use App\Http\Resources\PaginatedCollection;
use App\Models\Order;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Always starts from the customer's own orders, so another customer's gives 404.
 */
class OrderController extends Controller
{
    public function index(PaginatedRequest $request, #[CurrentUser] User $user): PaginatedCollection
    {
        $orders = $user->orders()->with('items')->latest('id')->paginate($request->perPage())->withQueryString();

        return new PaginatedCollection($orders, OrderResource::class);
    }

    public function show(#[CurrentUser] User $user, string $number): OrderDetailResource
    {
        return new OrderDetailResource($this->find($user, $number));
    }

    public function store(PlaceOrderRequest $request, #[CurrentUser] User $user, PlaceOrder $placeOrder): JsonResponse
    {
        $address = $user->addresses()->find($request->integer('address_id'));

        if ($address === null) {
            throw ValidationException::withMessages(['address_id' => __('shop.unknown_address')]);
        }

        $order = $placeOrder->handle($user, $address, $request->quantities(), $request->integer('total'));

        return OrderDetailResource::make($order->load('items'))->response()->setStatusCode(201);
    }

    public function cancel(#[CurrentUser] User $user, string $number, CancelOrder $cancelOrder): OrderDetailResource
    {
        abort_unless($cancelOrder->handle($this->find($user, $number)), 409, __('shop.cannot_cancel'));

        return new OrderDetailResource($this->find($user, $number));
    }

    public function pay(#[CurrentUser] User $user, string $number, StartPayment $startPayment): JsonResponse
    {
        $order = $this->find($user, $number)->setRelation('user', $user);

        return response()->json(['data' => ['url' => $startPayment->handle($order)]]);
    }

    private function find(User $user, string $number): Order
    {
        return $user->orders()->with('items')->where('number', $number)->firstOrFail();
    }
}
