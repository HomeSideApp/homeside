<?php

namespace App\Actions\Economy;

use App\Models\Household;
use App\Models\SettlementCycle;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Returns the open settlement cycle of a household, creating it when needed.
 */
final class GetOrCreateOpenCycle
{
    /**
     * Get or create the single open settlement cycle of a household.
     *
     * The household row is locked while the cycle is resolved so concurrent requests never
     * open two cycles for the same household. A new cycle starts at the previous close date.
     *
     * @param  Household|string  $household  The household model or identifier.
     * @param  User|null  $openedBy  The user opening the cycle, when available.
     * @return SettlementCycle The open cycle of the household.
     */
    public function execute(Household|string $household, ?User $openedBy = null): SettlementCycle
    {
        $householdId = $household instanceof Household ? $household->id : $household;

        return DB::transaction(function () use ($householdId): SettlementCycle {
            $lockedHousehold = Household::query()->whereKey($householdId)->lockForUpdate()->firstOrFail();

            $open = SettlementCycle::query()
                ->forHousehold($lockedHousehold->id)
                ->open()
                ->lockForUpdate()
                ->first();

            if ($open !== null) {
                return $open;
            }

            $lastClosedAt = SettlementCycle::query()
                ->forHousehold($lockedHousehold->id)
                ->closed()
                ->orderByDesc('closed_at')
                ->value('closed_at');

            return SettlementCycle::create([
                'household_id' => $lockedHousehold->id,
                'opened_at' => $lastClosedAt !== null ? Carbon::parse($lastClosedAt) : now(),
            ]);
        });
    }
}
