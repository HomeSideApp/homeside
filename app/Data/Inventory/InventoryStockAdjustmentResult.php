<?php

namespace App\Data\Inventory;

use App\Models\InventoryItem;

final readonly class InventoryStockAdjustmentResult
{
    public function __construct(
        public InventoryItem $item,
        public float $previousTotal,
        public float $newTotal,
        public bool $lowStock,
        public bool $addedToList,
        public ?string $listItemId,
        public ?string $listName,
    ) {}
}
