<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin OrderItem */
class OrderItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'product_id' => $this->product_id,
            'name' => $this->translated('name'),
            'unit_price' => $this->unit_price,
            'quantity' => $this->quantity,
            'total' => $this->unit_price * $this->quantity,
        ];
    }
}
