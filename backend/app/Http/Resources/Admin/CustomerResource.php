<?php

namespace App\Http\Resources\Admin;

use App\Models\User;
use App\Support\DemoPrivacy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class CustomerResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $isHidden = DemoPrivacy::hides($request, $this->resource);

        return [
            'id' => $this->id,
            'name' => $isHidden ? $this->initials() : $this->name,
            'email' => $isHidden ? DemoPrivacy::HIDDEN : $this->email,
        ];
    }
}
