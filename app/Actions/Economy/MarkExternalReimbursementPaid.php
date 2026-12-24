<?php

namespace App\Actions\Economy;

use App\Enums\ContactRelation;
use App\Enums\ReimbursementStatus;
use App\Enums\TransactionScope;
use App\Models\EconomicTransaction;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Marks a private external reimbursement as paid by the expense creator.
 */
final class MarkExternalReimbursementPaid
{
    /**
     * Mark the private reimbursement of a shared-with-contact expense as paid.
     *
     * @param  EconomicTransaction  $transaction  The private expense to mark.
     * @param  User  $actor  The user marking the reimbursement as paid.
     * @return EconomicTransaction The refreshed transaction.
     */
    public function execute(EconomicTransaction $transaction, User $actor): EconomicTransaction
    {
        if ($transaction->created_by !== $actor->id) {
            throw ValidationException::withMessages([
                'transaction' => __('app.errors.permission_denied'),
            ]);
        }

        if ($transaction->isReadOnly()) {
            throw ValidationException::withMessages([
                'transaction' => __('app.validation.transaction_closed_cycle'),
            ]);
        }

        if ($transaction->reimbursement_status === ReimbursementStatus::Paid) {
            return $transaction;
        }

        if ($transaction->scope !== TransactionScope::Personal
            || $transaction->contact_relation !== ContactRelation::Shared
            || $transaction->reimbursement_status !== ReimbursementStatus::Pending) {
            throw ValidationException::withMessages([
                'reimbursement_status' => __('app.validation.reimbursement_not_pending'),
            ]);
        }

        $hasContact = $transaction->contacts()->wherePivot('role', 'related')->exists();

        if (! $hasContact) {
            throw ValidationException::withMessages([
                'contact_id' => __('app.validation.contact_required_for_reimbursement'),
            ]);
        }

        $transaction->update(['reimbursement_status' => ReimbursementStatus::Paid]);

        return $transaction->refresh();
    }
}
