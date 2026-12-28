<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * The page of one craft. The list leaves these out, because it doesn't show them.
 */
class ProductDetailResource extends ProductResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'description' => $this->translated('description'),
            'images' => ProductImageResource::collection($this->images),
        ];
    }
}
