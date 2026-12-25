<?php

namespace App\Data\Inventory;

use App\Enums\Inventory\InventoryRelationType;

final readonly class CreateInventoryRelationData
{
    public function __construct(
        public string $relatedItemId,
        public InventoryRelationType $type,
        public ?float $quantity,
        public ?int $replacementIntervalDays,
        public ?string $notes,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            relatedItemId: (string) $data['related_item_id'],
            type: InventoryRelationType::from((string) $data['type']),
            quantity: isset($data['quantity']) ? (float) $data['quantity'] : null,
            replacementIntervalDays: isset($data['replacement_interval_days']) ? (int) $data['replacement_interval_days'] : null,
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
        );
    }
}
