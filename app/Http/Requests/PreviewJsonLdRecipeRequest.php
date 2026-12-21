<?php

namespace App\Http\Requests;

use App\Models\Recipe;
use Illuminate\Foundation\Http\FormRequest;

class PreviewJsonLdRecipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Recipe::class) ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'url' => ['required_without:json_ld', 'nullable', 'url', 'max:2048'],
            'json_ld' => ['required_without:url', 'nullable', 'string', 'max:200000'],
        ];
    }
}
