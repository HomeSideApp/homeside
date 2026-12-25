<?php

namespace App\Data\Inventory;

use Illuminate\Support\Carbon;

final readonly class InventoryNewExpenseData
{
    public function __construct(
        public ?string $title,
        public int $amountMinor,
        public ?string $currency,
        public ?Carbon $occurredAt,
        public ?string $categoryId,
        public ?string $notes,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $amountMinor = isset($data['amount_minor'])
            ? (int) $data['amount_minor']
            : (isset($data['amount']) ? (int) round(((float) $data['amount']) * 100) : 0);

        return new self(
            title: isset($data['title']) ? trim((string) $data['title']) : null,
            amountMinor: $amountMinor,
            currency: isset($data['currency']) ? strtoupper((string) $data['currency']) : null,
            occurredAt: isset($data['occurred_at']) ? Carbon::parse($data['occurred_at']) : null,
            categoryId: isset($data['category_id']) ? (string) $data['category_id'] : null,
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
        );
    }
}
