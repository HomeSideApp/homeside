<?php

namespace App\Actions\Economy\Concerns;

use App\Enums\ContactRelation;
use App\Enums\ReimbursementStatus;
use App\Enums\TransactionScope;
use App\Models\Category;
use App\Models\EconomicAccount;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Shared validation rules for economic transaction create and update actions.
 */
trait ValidatesEconomicTransactionInput
{
    /**
     * Assert that a supplied category identifier exists.
     *
     * @param  string|null  $categoryId  The optional category identifier.
     * @return void This method does not return a value.
     */
    protected function assertCategoryExists(?string $categoryId): void
    {
        if ($categoryId === null) {
            return;
        }

        if (! Category::query()->whereKey($categoryId)->exists()) {
            throw ValidationException::withMessages([
                'category_id' => __('app.validation.category_not_found'),
            ]);
        }
    }

    /**
     * Resolve and validate the funding account and payment method of a transaction.
     *
     * @param  string|null  $accountId  The requested funding account identifier.
     * @param  string|null  $paymentMethodId  The requested payment method identifier.
     * @param  TransactionScope  $scope  The effective transaction scope.
     * @param  string|null  $householdId  The effective transaction household identifier.
     * @param  User  $accountOwner  The transaction creator used for ownership and membership checks.
     * @return EconomicAccount|null The resolved account, or null when no account was selected.
     */
    protected function resolveFundingAccount(
        ?string $accountId,
        ?string $paymentMethodId,
        TransactionScope $scope,
        ?string $householdId,
        User $accountOwner,
    ): ?EconomicAccount {
        $account = null;

        if ($accountId !== null) {
            $account = EconomicAccount::query()->whereKey($accountId)->first();

            if ($account === null) {
                throw ValidationException::withMessages([
                    'account_id' => __('app.validation.account_not_owned'),
                ]);
            }

            if ($account->household_id !== null) {
                if ($householdId === null || $account->household_id !== $householdId) {
                    throw ValidationException::withMessages([
                        'account_id' => __('app.validation.common_account_wrong_household'),
                    ]);
                }

                if ($scope !== TransactionScope::Shared) {
                    throw ValidationException::withMessages([
                        'account_id' => __('app.validation.common_account_requires_shared'),
                    ]);
                }

                $isMember = HouseholdMember::query()
                    ->where('household_id', $account->household_id)
                    ->where('user_id', $accountOwner->id)
                    ->exists();

                if (! $isMember) {
                    throw ValidationException::withMessages([
                        'account_id' => __('app.validation.account_not_owned'),
                    ]);
                }
            } elseif ($account->user_id !== $accountOwner->id) {
                throw ValidationException::withMessages([
                    'account_id' => __('app.validation.account_not_owned'),
                ]);
            }
        }

        if ($paymentMethodId !== null) {
            if ($account === null) {
                throw ValidationException::withMessages([
                    'payment_method_id' => __('app.validation.payment_method_requires_account'),
                ]);
            }

            $belongsToAccount = PaymentMethod::query()
                ->whereKey($paymentMethodId)
                ->availableForAccountOwner($account->user_id)
                ->whereHas('accounts', fn ($query) => $query->whereKey($account->id))
                ->exists();

            if (! $belongsToAccount) {
                throw ValidationException::withMessages([
                    'payment_method_id' => __('app.validation.payment_method_not_in_account'),
                ]);
            }
        }

        return $account;
    }

    /**
     * Validate and normalize the private contact reimbursement fields.
     *
     * @param  TransactionScope  $scope  The effective transaction scope.
     * @param  string|null  $contactId  The effective linked contact identifier.
     * @param  ContactRelation|null  $contactRelation  The requested contact relation.
     * @param  int|null  $reimbursableAmountMinor  The requested reimbursement amount in minor units.
     * @param  ReimbursementStatus|null  $reimbursementStatus  The requested reimbursement status.
     * @return array{0: ContactRelation|null, 1: int|null, 2: ReimbursementStatus|null} The normalized contact relation fields.
     */
    protected function normalizeContactFields(
        TransactionScope $scope,
        ?string $contactId,
        ?ContactRelation $contactRelation,
        ?int $reimbursableAmountMinor,
        ?ReimbursementStatus $reimbursementStatus,
    ): array {
        if ($scope !== TransactionScope::Personal) {
            if ($contactRelation !== null || $reimbursableAmountMinor !== null || $reimbursementStatus !== null) {
                throw ValidationException::withMessages([
                    'contact_relation' => __('app.validation.shared_cannot_carry_contact'),
                ]);
            }

            return [null, null, null];
        }

        if ($contactId === null) {
            if ($contactRelation !== null || $reimbursableAmountMinor !== null || $reimbursementStatus !== null) {
                throw ValidationException::withMessages([
                    'contact_id' => __('app.validation.contact_required_for_reimbursement'),
                ]);
            }

            return [null, null, null];
        }

        if ($contactRelation === null) {
            if ($reimbursableAmountMinor !== null || $reimbursementStatus !== null) {
                throw ValidationException::withMessages([
                    'contact_relation' => __('app.validation.contact_relation_required_for_reimbursement'),
                ]);
            }

            return [null, null, null];
        }

        if ($contactRelation === ContactRelation::Invitation) {
            return [ContactRelation::Invitation, null, null];
        }

        if ($reimbursableAmountMinor === null || $reimbursableAmountMinor <= 0) {
            throw ValidationException::withMessages([
                'reimbursable_amount_minor' => __('app.validation.shared_contact_requires_amount'),
            ]);
        }

        return [
            ContactRelation::Shared,
            $reimbursableAmountMinor,
            $reimbursementStatus ?? ReimbursementStatus::Pending,
        ];
    }

    /**
     * Resolve the payer membership for a transaction.
     *
     * @param  string|null  $householdId  The effective transaction household identifier.
     * @param  TransactionScope  $scope  The effective transaction scope.
     * @param  EconomicAccount|null  $account  The resolved funding account, if any.
     * @param  string  $creatorId  The id of the transaction creator.
     * @param  string|null  $providedPaidBy  The explicit payer membership identifier, when supplied.
     * @param  bool  $paidByProvided  Whether the payer identifier was explicitly supplied.
     * @param  string|null  $existingPaidBy  The currently stored payer membership identifier.
     * @return string|null The resolved payer membership identifier, or null when not applicable.
     */
    protected function resolvePaidByMember(
        ?string $householdId,
        TransactionScope $scope,
        ?EconomicAccount $account,
        string $creatorId,
        ?string $providedPaidBy,
        bool $paidByProvided,
        ?string $existingPaidBy = null,
    ): ?string {
        if ($account !== null && $account->household_id !== null) {
            if ($paidByProvided && $providedPaidBy !== null) {
                throw ValidationException::withMessages([
                    'paid_by_member_id' => __('app.validation.common_account_forbids_payer'),
                ]);
            }

            return null;
        }

        if ($scope !== TransactionScope::Shared || $householdId === null) {
            if ($paidByProvided && $providedPaidBy !== null) {
                throw ValidationException::withMessages([
                    'paid_by_member_id' => __('app.validation.paid_by_only_shared'),
                ]);
            }

            return null;
        }

        if ($paidByProvided && $providedPaidBy !== null) {
            $belongs = HouseholdMember::query()
                ->whereKey($providedPaidBy)
                ->where('household_id', $householdId)
                ->exists();

            if (! $belongs) {
                throw ValidationException::withMessages([
                    'paid_by_member_id' => __('app.validation.paid_by_not_member'),
                ]);
            }

            return $providedPaidBy;
        }

        if (! $paidByProvided && $existingPaidBy !== null) {
            $stillMember = HouseholdMember::query()
                ->whereKey($existingPaidBy)
                ->where('household_id', $householdId)
                ->exists();

            if ($stillMember) {
                return $existingPaidBy;
            }
        }

        return HouseholdMember::query()
            ->where('household_id', $householdId)
            ->where('user_id', $creatorId)
            ->value('id');
    }

    /**
     * Resolve the linked "related" contact identifier of an existing transaction.
     *
     * @param  EconomicTransaction  $transaction  The transaction to inspect.
     * @return string|null The linked contact identifier, if any.
     */
    protected function relatedContactId(EconomicTransaction $transaction): ?string
    {
        $contact = $transaction->contacts()->wherePivot('role', 'related')->first();

        return $contact?->id;
    }

    /**
     * Determine whether the actor is a household admin for the transaction household.
     *
     * @param  EconomicTransaction  $transaction  The transaction being edited.
     * @param  User  $actor  The acting user.
     * @return bool True when the actor administers the transaction household.
     */
    protected function isHouseholdAdminForTransaction(EconomicTransaction $transaction, User $actor): bool
    {
        if ($transaction->household_id === null) {
            return false;
        }

        $household = Household::query()->whereKey($transaction->household_id)->first();

        return $household?->isAdmin($actor) ?? false;
    }
}
