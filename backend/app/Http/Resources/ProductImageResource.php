<?php

namespace App\Http\Resources;

use App\Models\ProductImage;
use App\Services\PictureStore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProductImage */
class ProductImageResource extends JsonResource
{
    /** @return array<string, string> */
    public function toArray(Request $request): array
    {
        return [
            ...PictureStore::urls($this->path),
            'alt' => $this->translated('alt'),
        ];
    }
}
