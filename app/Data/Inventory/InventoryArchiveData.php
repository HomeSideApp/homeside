<?php

namespace App\Data\Inventory;

use App\Enums\Inventory\InventoryArchiveReason;

final readonly class InventoryArchiveData
{
    public function __construct(
        public ?InventoryArchiveReason $reason,
        public ?string $replacedByItemId,
        public ?string $notes,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            reason: isset($data['reason']) ? InventoryArchiveReason::from((string) $data['reason']) : null,
            replacedByItemId: isset($data['replaced_by_item_id']) ? (string) $data['replaced_by_item_id'] : null,
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
        );
    }
}
