<?php

namespace App\Events\Inventory;

use App\Models\InventoryItem;
use App\Models\InventoryRestockRule;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Dispatched when a manual stock change leaves an item at or below its restock threshold.
 */
final class InventoryLowStockDetected
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly InventoryItem $item,
        public readonly float $stock,
        public readonly InventoryRestockRule $rule,
    ) {}
}
