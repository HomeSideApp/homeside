<?php

namespace App\Listeners;

use App\Events\Inventory\InventoryLowStockDetected;
use App\Services\Inventory\InventoryAlertDispatcher;

/**
 * Dispatches the immediate low-stock inventory notification when the event fires.
 */
final class DispatchLowStockInventoryAlert
{
    public function __construct(private readonly InventoryAlertDispatcher $dispatcher) {}

    public function handle(InventoryLowStockDetected $event): void
    {
        $this->dispatcher->dispatchLowStock($event->item, $event->stock);
    }
}
