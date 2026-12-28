<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;

/**
 * The page of one craft. The list leaves these out, because it doesn't show them.
 */
class ProductDetailResource extends ProductResource
{
    /** @param  bool|null  $canReview  null for a visitor */
    public function __construct(Product $product, private readonly ?bool $canReview)
    {
        parent::__construct($product);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'description' => $this->translated('description'),
            // The website can send the customer to the vote when the craft is sold out
            'product_idea_id' => $this->openIdea?->id,
            'can_review' => $this->canReview,
            'images' => ProductImageResource::collection($this->images),
        ];
    }
}
