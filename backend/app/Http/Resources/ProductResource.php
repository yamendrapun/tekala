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
            // Left out of the cart, which doesn't show them. null while nobody has written a review
            'rating' => $this->whenAggregated('reviews', 'rating', 'avg', fn (mixed $average): float => round((float) $average, 1)),
            'reviews_count' => $this->whenCounted('reviews'),
            'category' => new CategoryResource($this->category),
            'image' => ProductImageResource::make($this->images->first()),
        ];
    }
}
