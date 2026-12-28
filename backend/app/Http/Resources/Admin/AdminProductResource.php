<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\ProductImageResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Both languages at once, because the admin edits them together.
 *
 * @mixin Product
 */
class AdminProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name_en' => $this->name_en,
            'name_ja' => $this->name_ja,
            'description_en' => $this->description_en,
            'description_ja' => $this->description_ja,
            'origin' => $this->origin,
            'price' => $this->price,
            'stock' => $this->stock,
            'is_published' => $this->is_published,
            'category' => new AdminCategoryResource($this->category),
            'images' => ProductImageResource::collection($this->images),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
        ];
    }
}
