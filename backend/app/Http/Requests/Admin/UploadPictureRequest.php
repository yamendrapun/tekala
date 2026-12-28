<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UploadPictureRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            // Looks into the file and doesn't trust its name. No SVG, because it can contain a
            // program. The limit in pixels keeps a small file from filling the memory.
            'image' => [
                'bail', 'required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240',
                'dimensions:min_width=400,min_height=400,max_width=6000,max_height=6000',
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['image.dimensions' => __('shop.picture_size')];
    }
}
