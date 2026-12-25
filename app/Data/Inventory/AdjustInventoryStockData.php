<?php

namespace App\Data\Inventory;

final readonly class AdjustInventoryStockData
{
    public function __construct(
        public string $mode,
        public float $quantity,
        public ?string $reason,
        public ?string $notes,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            mode: (string) $data['mode'],
            quantity: (float) $data['quantity'],
            reason: isset($data['reason']) ? (string) $data['reason'] : null,
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
        );
    }
}
