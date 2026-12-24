<?php

namespace App\Actions\Economy;

use App\Models\Category;

/**
 * Lists the category catalogue used by economy forms.
 */
final class ListCategoryOptions
{
    /**
     * List every category with the fields the transaction forms consume.
     *
     * @return list<array{id: string, name: string, slug: string, color: string|null}> The serialized categories.
     */
    public function execute(): array
    {
        return array_values(Category::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => (string) $category->localized('name'),
                'slug' => $category->slug,
                'color' => $category->color,
            ])
            ->all());
    }
}
