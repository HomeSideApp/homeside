<?php

namespace App\Data\Inventory;

final readonly class ReturnInventoryLoanData
{
    public function __construct(
        public ?float $returnQuantity,
        public ?string $notes,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $quantity = $data['return_quantity'] ?? null;

        return new self(
            returnQuantity: $quantity === null || $quantity === '' ? null : (float) $quantity,
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
        );
    }
}
