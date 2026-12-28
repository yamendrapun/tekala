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
            // The website can send the customer to the vote when the craft is sold out
            'product_idea_id' => $this->openIdea?->id,
            'images' => ProductImageResource::collection($this->images),
        ];
    }
}
