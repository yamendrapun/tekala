<?php

namespace App\Http\Resources;

use App\Models\ProductIdea;
use App\Services\PictureStore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductIdea */
class ProductIdeaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->translated('name'),
            'description' => $this->translated('description'),
            'origin' => $this->origin,
            'image' => $this->image_path === null ? null : [
                ...PictureStore::urls($this->image_path),
                'alt' => $this->translated('name'),
            ],
            'status' => $this->status,
            'votes_count' => $this->votes_count,
            // null for a visitor, so that the website knows the difference
            'has_voted' => $this->whenHas('has_voted', fn (mixed $hasVoted): bool => (bool) $hasVoted, null),
            // A hidden craft stays a secret
            'product_slug' => $this->product?->is_published ? $this->product->slug : null,
        ];
    }
}
