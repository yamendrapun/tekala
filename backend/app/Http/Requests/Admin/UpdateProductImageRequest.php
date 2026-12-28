<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductImageRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'alt_en' => ['sometimes', 'required', 'string', 'max:200'],
            'alt_ja' => ['sometimes', 'required', 'string', 'max:200'],
            // 1 makes it the main picture
            'position' => ['sometimes', 'required', 'integer', 'min:1', 'max:'.config()->integer('shop.max_images')],
        ];
    }
}
