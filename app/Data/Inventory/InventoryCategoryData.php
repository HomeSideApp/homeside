<?php

namespace App\Data\Inventory;

use App\Enums\Inventory\InventoryCategoryKind;

final readonly class InventoryCategoryData
{
    public function __construct(
        public string $name,
        public ?string $icon,
        public ?string $color,
        public InventoryCategoryKind $kind,
        public int $sortOrder,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            name: trim((string) $data['name']),
            icon: isset($data['icon']) ? (string) $data['icon'] : null,
            color: isset($data['color']) ? (string) $data['color'] : null,
            kind: isset($data['kind']) ? InventoryCategoryKind::from((string) $data['kind']) : InventoryCategoryKind::Object,
            sortOrder: (int) ($data['sort_order'] ?? 0),
        );
    }
}
