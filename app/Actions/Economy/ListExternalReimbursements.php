<?php

namespace App\Actions\Economy;

use App\Enums\ContactRelation;
use App\Enums\ReimbursementStatus;
use App\Enums\TransactionScope;
use App\Enums\TransactionType;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\User;
use App\Support\HouseholdAccess;

/**
 * Lists the private pending external reimbursements of a viewer.
 */
final class ListExternalReimbursements
{
    /**
     * List the viewer's private expenses waiting for an external contact reimbursement.
     *
     * In a household context the list contains the private expenses of that household plus the
     * viewer's household-less private expenses. In the personal context it contains every
     * private expense in the households the viewer still belongs to plus their household-less ones.
     *
     * @param  User  $viewer  The authenticated viewer and expense creator.
     * @param  Household|null  $household  The household context, or null for the personal context.
     * @return list<array{transaction_id: string, title: string, contact_name: string|null, amount_minor: int, currency: string, status: string, occurred_at: string|null, can_mark_paid: bool, household_id: string|null}>
     */
    public function execute(User $viewer, ?Household $household = null): array
    {
        $householdIds = $household !== null
            ? [$household->id]
            : app(HouseholdAccess::class)->householdIds($viewer, 'economy');

        $transactions = EconomicTransaction::query()
            ->where('created_by', $viewer->id)
            ->where('type', TransactionType::Expense)
            ->where('scope', TransactionScope::Personal)
            ->where('contact_relation', ContactRelation::Shared)
            ->where('reimbursement_status', ReimbursementStatus::Pending)
            ->where(function ($nested) use ($householdIds): void {
                $nested->whereNull('household_id');

                if ($householdIds !== []) {
                    $nested->orWhereIn('household_id', $householdIds);
                }
            })
            ->with(['contacts' => fn ($query) => $query->wherePivot('role', 'related')])
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->get();

        return array_values($transactions
            ->map(function (EconomicTransaction $transaction) use ($viewer): array {
                $contact = $transaction->contacts->first();

                return [
                    'transaction_id' => $transaction->id,
                    'title' => $transaction->title,
                    'contact_name' => $contact?->display_name,
                    'amount_minor' => (int) ($transaction->reimbursable_amount_minor ?? 0),
                    'currency' => $transaction->currency,
                    'status' => $transaction->reimbursement_status instanceof ReimbursementStatus
                        ? $transaction->reimbursement_status->value
                        : ReimbursementStatus::Pending->value,
                    'occurred_at' => $transaction->occurred_at?->toISOString(),
                    'household_id' => $transaction->household_id,
                    'can_mark_paid' => $transaction->created_by === $viewer->id
                        && ! $transaction->isReadOnly()
                        && $contact !== null,
                ];
            })
            ->all());
    }
}
