<?php

namespace App\Http\Resources\Admin;

use App\Models\ProductIdea;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Both languages at once, because the admin edits them together.
 *
 * @mixin ProductIdea
 */
class AdminProductIdeaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'name_en' => $this->name_en,
            'name_ja' => $this->name_ja,
            'description_en' => $this->description_en,
            'description_ja' => $this->description_ja,
            'origin' => $this->origin,
            'status' => $this->status,
            'votes_count' => $this->votes_count,
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
        ];
    }
}
