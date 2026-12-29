<?php

namespace App\Http\Resources;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

/**
 * The page of one craft. The list leaves these out, because it doesn't show them.
 */
class ProductDetailResource extends ProductResource
{
    /** @param  bool|null  $canReview  null for a visitor */
    public function __construct(Product $product, private readonly ?bool $canReview, private readonly ?Review $myReview)
    {
        parent::__construct($product);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'description' => $this->translated('description'),
            // The customer can vote on the page of a sold-out craft
            'product_idea' => $this->openIdea ? new ProductIdeaResource($this->openIdea) : null,
            'can_review' => $this->canReview,
            // Otherwise the customer would have to look for it in the pages of the list
            'my_review' => $this->myReview ? new ReviewResource($this->myReview) : null,
            'images' => ProductImageResource::collection($this->images),
        ];
    }
}
