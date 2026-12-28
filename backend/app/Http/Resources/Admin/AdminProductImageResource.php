<?php

namespace App\Http\Resources\Admin;

use App\Models\ProductImage;
use App\Services\PictureStore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductImage */
class AdminProductImageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            ...PictureStore::urls($this->path),
            'alt_en' => $this->alt_en,
            'alt_ja' => $this->alt_ja,
            'position' => $this->position,
        ];
    }
}
