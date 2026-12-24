<?php

namespace App\Actions\Economy;

use App\Enums\SettlementPaymentStatus;
use App\Models\HouseholdMember;
use App\Models\SettlementPayment;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Marks a pending settlement transfer as paid.
 */
final class MarkSettlementPaymentPaid
{
    /**
     * Mark a settlement payment paid on behalf of a household admin or the debtor member.
     *
     * @param  SettlementPayment  $payment  The payment to mark as paid.
     * @param  User  $actor  The user marking the payment as paid.
     * @return SettlementPayment The refreshed payment.
     */
    public function execute(SettlementPayment $payment, User $actor): SettlementPayment
    {
        if ($payment->isPaid()) {
            return $payment;
        }

        $isAdmin = HouseholdMember::query()
            ->where('household_id', $payment->household_id)
            ->where('user_id', $actor->id)
            ->where('role', 'admin')
            ->exists();

        $isDebtor = $payment->from_member_id !== null
            && ! $payment->from_external
            && HouseholdMember::query()
                ->whereKey($payment->from_member_id)
                ->where('household_id', $payment->household_id)
                ->where('user_id', $actor->id)
                ->exists();

        if (! $isAdmin && ! $isDebtor) {
            throw ValidationException::withMessages([
                'payment' => __('app.errors.permission_denied'),
            ]);
        }

        $payment->update([
            'status' => SettlementPaymentStatus::Paid,
            'marked_by' => $actor->id,
            'marked_at' => now(),
        ]);

        return $payment->refresh();
    }
}
