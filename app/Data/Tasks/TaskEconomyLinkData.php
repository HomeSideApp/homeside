<?php

namespace App\Data\Tasks;

use App\Data\Inventory\InventoryEconomyLinkData;
use App\Data\Inventory\InventoryNewExpenseData;
use Illuminate\Support\Carbon;

final readonly class TaskEconomyLinkData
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
        $newExpense = $data['new_expense'] ?? null;
        $expense = is_array($newExpense) && $newExpense !== []
            ? InventoryNewExpenseData::fromArray($newExpense)
            : null;

        if ($transactionId === null && $expense === null) {
            return null;
        }

        return new self($transactionId, $expense);
    }

    public function toInventoryLink(): InventoryEconomyLinkData
    {
        return new InventoryEconomyLinkData($this->economicTransactionId, $this->newExpense);
    }

    public function hasNewExpense(): bool
    {
        return $this->newExpense !== null;
    }

    public function occurredAt(): ?Carbon
    {
        return $this->newExpense?->occurredAt;
    }
}
