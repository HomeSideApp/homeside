<?php

namespace App\Console\Commands;

use App\Models\Household;
use App\Services\Inventory\InventoryAlertDispatcher;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daily command that dispatches due warranty, maintenance, loan and low-stock alerts.
 */
final class NotifyDueInventoryAlerts extends Command
{
    protected $signature = 'inventory:notify-due';

    protected $description = 'Dispatch due inventory alerts (warranties, maintenance, overdue loans, low stock)';

    public function handle(InventoryAlertDispatcher $dispatcher): int
    {
        $dispatched = 0;

        Household::query()
            ->whereHas('modules', fn (Builder $modules): Builder => $modules
                ->where('module', 'inventory')
                ->where('enabled', true))
            ->with('modules')
            ->orderBy('id')
            ->chunk(50, function ($households) use ($dispatcher, &$dispatched): void {
                foreach ($households as $household) {
                    $dispatched += $dispatcher->dispatchDueForHousehold($household);
                }
            });

        $this->info('Dispatched '.$dispatched.' inventory alerts.');

        return self::SUCCESS;
    }
}
