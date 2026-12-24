<?php

namespace App\Actions\Economy;

use App\Enums\SettlementCloseReason;
use App\Enums\SettlementPaymentStatus;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\SettlementCycle;
use App\Models\SettlementPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Closes the open settlement cycle of a household and generates its pending payments.
 */
final class CloseSettlementCycle
{
    /**
     * @param  ComputeSettlementBalances  $balances  The balance calculator.
     * @param  GetOrCreateOpenCycle  $getOrCreateOpenCycle  The open cycle resolver.
     */
    public function __construct(
        private readonly ComputeSettlementBalances $balances,
        private readonly GetOrCreateOpenCycle $getOrCreateOpenCycle,
    ) {}

    /**
     * Close the open cycle of a household, stamping liquidable expenses and generating payments.
     *
     * Manual closes require a household administrator. System auto-closes on member exit use the
     * MemberLeft reason and record the member name snapshot.
     *
     * @param  Household  $household  The household whose cycle is closed.
     * @param  User|null  $closedBy  The user closing the cycle, or null for a system auto-close.
     * @param  SettlementCloseReason  $reason  The close reason.
     * @param  string|null  $leftMemberName  The member name snapshot for member-exit auto-closes.
     * @return SettlementCycle|null The closed cycle, or null when there was nothing to settle.
     */
    public function execute(
        Household $household,
        ?User $closedBy = null,
        SettlementCloseReason $reason = SettlementCloseReason::Manual,
        ?string $leftMemberName = null,
    ): ?SettlementCycle {
        if ($reason === SettlementCloseReason::Manual) {
            $isAdmin = $closedBy !== null && HouseholdMember::query()
                ->where('household_id', $household->id)
                ->where('user_id', $closedBy->id)
                ->where('role', 'admin')
                ->exists();

            if (! $isAdmin) {
                throw ValidationException::withMessages([
                    'close' => __('app.validation.household_admin_required'),
                ]);
            }
        }

        return DB::transaction(function () use ($household, $closedBy, $reason, $leftMemberName): ?SettlementCycle {
            $lockedHousehold = Household::query()->whereKey($household->id)->lockForUpdate()->firstOrFail();

            $openCycle = SettlementCycle::query()
                ->forHousehold($lockedHousehold->id)
                ->open()
                ->lockForUpdate()
                ->first();

            $liquidable = EconomicTransaction::query()
                ->liquidableForSettlement($lockedHousehold->id)
                ->lockForUpdate()
                ->get();

            if ($liquidable->isEmpty()) {
                return null;
            }

            $cycle = $openCycle ?? $this->getOrCreateOpenCycle->execute($lockedHousehold, $closedBy);

            $computed = $this->balances->execute($lockedHousehold, $cycle);
            $stampedIds = [];

            foreach ($computed['currencies'] as $bucket) {
                /** @var array{currency: string, transaction_ids: list<string>, balances: list<array<string, mixed>>} $bucket */
                $payments = $this->balances->greedyPayments($bucket, $bucket['currency']);

                foreach ($payments as $payment) {
                    SettlementPayment::create([
                        'settlement_cycle_id' => $cycle->id,
                        'household_id' => $lockedHousehold->id,
                        'currency' => $payment['currency'],
                        'from_member_id' => $payment['from_member_id'],
                        'from_name' => $payment['from_name'],
                        'from_contact_id' => $payment['from_contact_id'],
                        'from_external' => $payment['from_external'],
                        'to_member_id' => $payment['to_member_id'],
                        'to_name' => $payment['to_name'],
                        'to_contact_id' => $payment['to_contact_id'],
                        'to_external' => $payment['to_external'],
                        'amount_minor' => $payment['amount_minor'],
                        'status' => SettlementPaymentStatus::Pending,
                        'marked_by' => null,
                        'marked_at' => null,
                        'description' => null,
                    ]);
                }

                $stampedIds = [...$stampedIds, ...$bucket['transaction_ids']];
            }

            if ($stampedIds !== []) {
                EconomicTransaction::query()
                    ->whereIn('id', array_values(array_unique($stampedIds)))
                    ->update(['settlement_cycle_id' => $cycle->id]);
            }

            $cycle->update([
                'closed_at' => now(),
                'closed_by' => $closedBy?->id,
                'close_reason' => $reason,
                'left_member_name' => $leftMemberName,
            ]);

            return $cycle->refresh()->load('payments');
        }, 3);
    }
}
