<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->translated('name'),
            'origin' => $this->origin,
            'price' => $this->price,
            'stock' => $this->stock,
            'category' => new CategoryResource($this->category),
            'image' => ProductImageResource::make($this->images->first()),
        ];
    }
}
