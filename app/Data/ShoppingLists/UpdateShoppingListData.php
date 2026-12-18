<?php

namespace App\Data\ShoppingLists;

use Illuminate\Http\UploadedFile;

/**
 * Data for updating an existing shopping list.
 */
final readonly class UpdateShoppingListData
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $cover = $data['cover_image'] ?? null;

        return new self(
            name: (string) $data['name'],
            description: array_key_exists('description', $data)
                ? (is_string($data['description']) && trim($data['description']) !== '' ? trim($data['description']) : null)
                : null,
            updateDescription: array_key_exists('description', $data),
            icon: array_key_exists('icon', $data)
                ? (is_string($data['icon']) && $data['icon'] !== '' ? $data['icon'] : null)
                : null,
            updateIcon: array_key_exists('icon', $data),
            coverImage: $cover instanceof UploadedFile ? $cover : null,
            removeCover: (bool) ($data['remove_cover'] ?? false),
        );
    }

    public function __construct(
        public string $name,
        public ?string $description = null,
        public bool $updateDescription = false,
        public ?string $icon = null,
        public bool $updateIcon = false,
        public ?UploadedFile $coverImage = null,
        public bool $removeCover = false,
    ) {}
}
