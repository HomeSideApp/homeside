<?php

namespace App\Data\Inventory;

final readonly class InventoryEconomyLinkData
{
    public function __construct(
        public ?string $economicTransactionId,
        public ?InventoryNewExpenseData $newExpense,
    ) {}

    /** @param array<string, mixed>|null $data */
    public static function fromArray(?array $data): ?self
    {
        if ($data === null || $data === []) {
            return null;
        }

        $transactionId = $data['economic_transaction_id'] ?? $data['transaction_id'] ?? null;
        $transactionId = is_string($transactionId) && $transactionId !== '' ? $transactionId : null;
        $newExpensePayload = $data['new_expense'] ?? null;
        $newExpense = is_array($newExpensePayload) && $newExpensePayload !== []
            ? InventoryNewExpenseData::fromArray($newExpensePayload)
            : null;

        if ($transactionId === null && $newExpense === null) {
            return null;
        }

        return new self($transactionId, $newExpense);
    }
}
