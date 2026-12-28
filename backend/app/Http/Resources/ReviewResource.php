<?php

namespace App\Http\Resources;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Review */
class ReviewResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'comment' => $this->comment,
            // Everybody can read this, so never the whole name
            'author' => $this->user?->initials(),
            'is_mine' => $this->user_id === $request->user()?->id,
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
