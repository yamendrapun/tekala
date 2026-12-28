<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Addresses\SaveAddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Always starts from the customer's own addresses, so another customer's gives 404.
 */
class AddressController extends Controller
{
    public function index(#[CurrentUser] User $user): AnonymousResourceCollection
    {
        return AddressResource::collection($user->addresses()->orderBy('id')->get());
    }

    public function store(SaveAddressRequest $request, #[CurrentUser] User $user): JsonResponse
    {
        abort_if($user->addresses()->count() >= config()->integer('shop.max_addresses'), 409, __('shop.too_many_addresses'));

        $address = $user->addresses()->create($request->validated());

        return AddressResource::make($address)->response()->setStatusCode(201);
    }

    public function update(SaveAddressRequest $request, #[CurrentUser] User $user, int $id): AddressResource
    {
        $address = $user->addresses()->findOrFail($id);
        $address->update($request->validated());

        return new AddressResource($address);
    }

    public function destroy(#[CurrentUser] User $user, int $id): Response
    {
        $user->addresses()->findOrFail($id)->delete();

        return response()->noContent();
    }
}
