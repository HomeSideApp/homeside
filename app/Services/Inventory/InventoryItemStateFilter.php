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
            'out_of_service' => $query->whereHas('incidents', fn (Builder $incidents): Builder => $incidents
                ->where('status', 'open')
                ->where('impact', 'out_of_service')),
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
            'maintenance_due' => $query->whereHas('maintenanceTasks', function (Builder $tasks) use ($today): void {
                $tasks->where('is_active', true)
                    ->whereNotNull('next_due_at')
                    ->whereDate('next_due_at', '>=', $today)
                    ->whereRaw('DATE(next_due_at) <= DATE_ADD(?, INTERVAL reminder_days_before DAY)', [$today]);
            }),
            'maintenance_overdue' => $query->whereHas('maintenanceTasks', function (Builder $tasks) use ($today): void {
                $tasks->where('is_active', true)
                    ->whereNotNull('next_due_at')
                    ->whereDate('next_due_at', '<', $today);
            }),
            'incidents' => $query->whereHas('incidents', fn (Builder $incidents): Builder => $incidents
                ->where('status', 'open')),
            default => $query,
        };
    }
}
