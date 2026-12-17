<?php

namespace App\Data\ShoppingLists;

use Illuminate\Http\UploadedFile;

/**
 * Data for creating a new shopping list.
 */
final readonly class CreateShoppingListData
{
    /**
     * @param  array<string, mixed>  $data
     * @param  string|null  $id  The client-supplied UUIDv7 identity, or null when the server assigns one.
     */
    public static function fromArray(array $data, ?string $id = null): self
    {
        $cover = $data['cover_image'] ?? null;

        return new self(
            name: (string) $data['name'],
            id: $id,
            description: array_key_exists('description', $data) && is_string($data['description']) && trim($data['description']) !== ''
                ? trim($data['description'])
                : null,
            icon: array_key_exists('icon', $data) && is_string($data['icon']) && $data['icon'] !== ''
                ? $data['icon']
                : null,
            coverImage: $cover instanceof UploadedFile ? $cover : null,
        );
    }

    public function __construct(
        public string $name,
        public ?string $id = null,
        public ?string $description = null,
        public ?string $icon = null,
        public ?UploadedFile $coverImage = null,
    ) {}
}
