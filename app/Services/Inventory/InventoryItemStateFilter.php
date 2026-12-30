<?php

namespace App\Services\Inventory;

use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Applies the shared inventory item list state filters for web and API queries.
 */
final class InventoryItemStateFilter
{
    /** @var list<string> */
    public const array STATES = [
        'active',
        'archived',
        'all',
        'out_of_service',
        'borrowed',
        'low_stock',
        'warranty_active',
        'warranty_soon',
        'warranty_expired',
        'maintenance_due',
        'maintenance_overdue',
        'incidents',
    ];

    /**
     * @param  Builder<InventoryItem>  $query
     * @return Builder<InventoryItem>
     */
    public function apply(Builder $query, string $state): Builder
    {
        if ($state === 'archived') {
            return $query->archived();
        }
        if ($state === 'all') {
            return $query;
        }

        $query->active();
        $today = Carbon::today()->toDateString();

        return match ($state) {
            'out_of_service' => $query->whereHas('taskIncidents', fn (Builder $incidents): Builder => $incidents
                ->where('status', 'open')
                ->where('operational_status', 'out_of_service')),
            'borrowed' => $query->whereHas('loans', fn (Builder $loans): Builder => $loans
                ->whereNull('returned_at')
                ->whereColumn('returned_quantity', '<', 'quantity')),
            'low_stock' => $query->whereHas('restockRule', fn (Builder $rules): Builder => $rules
                ->where('alerts_enabled', true)),
            'warranty_active' => $query->whereHas('warranties', function (Builder $warranties) use ($today): void {
                $warranties->where('is_active', true)
                    ->where(function (Builder $nested) use ($today): void {
                        $nested->whereNull('expires_at')
                            ->orWhereDate('expires_at', '>=', $today);
                    });
            }),
            'warranty_soon' => $query->whereHas('warranties', function (Builder $warranties) use ($today): void {
                $warranties->where('is_active', true)
                    ->whereNotNull('expires_at')
                    ->whereDate('expires_at', '>=', $today)
                    ->whereRaw('expires_at <= DATE_ADD(?, INTERVAL reminder_days_before DAY)', [$today]);
            }),
            'warranty_expired' => $query->whereHas('warranties', function (Builder $warranties) use ($today): void {
                $warranties->where('is_active', true)
                    ->whereNotNull('expires_at')
                    ->whereDate('expires_at', '<', $today);
            }),
            'maintenance_due' => $query->whereHas('tasks', function (Builder $tasks) use ($today): void {
                $tasks->where('kind', 'maintenance')
                    ->whereNotIn('state', ['archived', 'cancelled', 'completed'])
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '>=', $today)
                    ->whereDate('due_date', '<=', Carbon::parse($today)->addDays(30)->toDateString());
            }),
            'maintenance_overdue' => $query->whereHas('tasks', function (Builder $tasks) use ($today): void {
                $tasks->where('kind', 'maintenance')
                    ->whereNotIn('state', ['archived', 'cancelled', 'completed'])
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '<', $today);
            }),
            'incidents' => $query->whereHas('taskIncidents', fn (Builder $incidents): Builder => $incidents
                ->where('status', 'open')),
            default => $query,
        };
    }
}
