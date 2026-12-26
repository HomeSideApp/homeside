<?php

namespace App\Services\Inventory;

use App\Models\InventoryLoan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Computes the household loan counters shown on web and API loan indexes.
 */
final class InventoryLoanStats
{
    /**
     * @return array{active_count: int, overdue_count: int, returns_this_week: int, completed_count: int}
     */
    public function forHousehold(string $householdId): array
    {
        $base = fn (): Builder => InventoryLoan::query()->forHousehold($householdId);
        $today = Carbon::today()->toDateString();
        $startOfWeek = Carbon::now()->startOfWeek();
        $now = Carbon::now();

        return [
            'active_count' => $base()->active()->count(),
            'overdue_count' => $base()
                ->active()
                ->whereNotNull('expected_return_at')
                ->whereDate('expected_return_at', '<', $today)
                ->count(),
            'returns_this_week' => $base()
                ->whereNotNull('returned_at')
                ->whereBetween('returned_at', [$startOfWeek, $now])
                ->count(),
            'completed_count' => $base()
                ->whereNotNull('returned_at')
                ->count(),
        ];
    }
}
