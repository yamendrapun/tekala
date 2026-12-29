<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\OrderDetailResource;
use App\Support\DemoPrivacy;
use Illuminate\Http\Request;

class AdminOrderDetailResource extends OrderDetailResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $order = parent::toArray($request);

        if (DemoPrivacy::hides($request, $this->user)) {
            $order['address'] = array_map(fn (): string => DemoPrivacy::HIDDEN, $order['address']);
        }

        return [
            ...$order,
            // null after the customer deletes the account
            'customer' => CustomerResource::make($this->user),
        ];
    }
}
