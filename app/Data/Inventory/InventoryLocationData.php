<?php

namespace App\Data\Inventory;

use App\Enums\Inventory\InventoryLocationType;
use Illuminate\Support\Carbon;

final readonly class InventoryLocationData
{
    public function __construct(
        public ?string $parentId,
        public string $name,
        public InventoryLocationType $type,
        public ?string $customType,
        public ?string $description,
        public ?int $capacitySlots,
        public ?string $photoPath,
        public int $sortOrder,
        public ?Carbon $lastReviewedAt,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            parentId: isset($data['parent_id']) ? (string) $data['parent_id'] : null,
            name: trim((string) $data['name']),
            type: InventoryLocationType::from((string) $data['type']),
            customType: isset($data['custom_type']) ? (string) $data['custom_type'] : null,
            description: isset($data['description']) ? (string) $data['description'] : null,
            capacitySlots: isset($data['capacity_slots']) ? (int) $data['capacity_slots'] : null,
            photoPath: isset($data['photo_path']) ? (string) $data['photo_path'] : null,
            sortOrder: (int) ($data['sort_order'] ?? 0),
            lastReviewedAt: isset($data['last_reviewed_at']) ? Carbon::parse($data['last_reviewed_at']) : null,
        );
    }
}
