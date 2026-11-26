<?php

namespace App\Http\Requests;

class UploadRecipeImageRequest extends ManageRecipeRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:12288', 'dimensions:max_width=10000,max_height=10000']];
    }
}
