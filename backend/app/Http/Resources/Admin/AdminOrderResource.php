<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\OrderResource;
use Illuminate\Http\Request;

class AdminOrderResource extends OrderResource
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
