<?php

namespace App\Http\Requests\Admin;

class AddProductImageRequest extends UploadPictureRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Required, because blind customers hear this in place of the picture
            'alt_en' => ['required', 'string', 'max:200'],
            'alt_ja' => ['required', 'string', 'max:200'],
        ];
    }
}
