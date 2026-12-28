<?php

namespace App\Http\Resources\Admin;

use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StockMovement */
class StockMovementResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'change' => $this->change,
            'reason' => $this->reason,
            'order_number' => $this->order?->number,
            // The admin who changed it by hand
            'changed_by' => $this->user?->name,
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
