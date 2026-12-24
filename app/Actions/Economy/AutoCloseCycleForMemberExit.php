<?php

namespace App\Actions\Economy;

use App\Enums\SettlementCloseReason;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\SettlementCycle;

/**
 * Auto-closes a household settlement cycle before a member leaves or is removed.
 */
final class AutoCloseCycleForMemberExit
{
    /**
     * @param  CloseSettlementCycle  $closeSettlementCycle  The cycle closing action.
     * @param  ComputeSettlementBalances  $computeSettlementBalances  The liquidable expense checker.
     */
    public function __construct(
        private readonly CloseSettlementCycle $closeSettlementCycle,
        private readonly ComputeSettlementBalances $computeSettlementBalances,
    ) {}

    /**
     * Close the open cycle with the MemberLeft reason when there are open settlement expenses.
     *
     * @param  Household  $household  The household the member is leaving.
     * @param  HouseholdMember  $member  The membership about to be removed.
     * @return SettlementCycle|null The auto-closed cycle, or null when nothing needed closing.
     */
    public function execute(Household $household, HouseholdMember $member): ?SettlementCycle
    {
        if (! $this->computeSettlementBalances->hasLiquidableExpenses($household)) {
            return null;
        }

        $member->loadMissing('user');
        $name = trim((string) ($member->user->name ?? ''));

        return $this->closeSettlementCycle->execute(
            $household,
            null,
            SettlementCloseReason::MemberLeft,
            $name !== '' ? $name : null,
        );
    }

    /**
     * Determine whether the household has liquidable unsettled expenses.
     *
     * @param  Household  $household  The household to inspect.
     * @return bool True when there are open settlement expenses.
     */
    public function hasOpenSettlementExpenses(Household $household): bool
    {
        return $this->computeSettlementBalances->hasLiquidableExpenses($household);
    }
}
