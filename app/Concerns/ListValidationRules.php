<?php

namespace App\Concerns;

/**
 * Shared validation rules for shopping list requests.
 */
trait ListValidationRules
{
    /**
     * Get the validation rules for a shopping list.
     *
     * @return array<string, mixed>
     */
    protected function listRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:50', 'regex:/^[a-z0-9][a-z0-9-]*$/'],
            'cover_image' => ['sometimes', 'nullable', 'file', 'image', 'max:12288', 'dimensions:max_width=10000,max_height=10000'],
            'remove_cover' => ['sometimes', 'boolean'],
        ];
    }
}
