<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\OrderDetailResource;
use Illuminate\Http\Request;

class AdminOrderDetailResource extends OrderDetailResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            // null after the customer deletes the account
            'customer' => CustomerResource::make($this->user),
        ];
    }
}
