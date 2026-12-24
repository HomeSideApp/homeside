<?php

namespace App\Actions\Economy;

use App\Data\Economy\EconomicAccountData;
use App\Models\EconomicAccount;
use App\Models\HouseholdMember;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Updates an existing economic account.
 */
final class UpdateEconomicAccount
{
    /**
     * Validate and apply the changes to an economic account, replacing its payment methods.
     *
     * Personal accounts can only be managed by their owner and common accounts by household
     * administrators. Payment methods must remain available to the account creator.
     *
     * @param  EconomicAccount  $account  The account to update.
     * @param  EconomicAccountData  $data  The validated account data to apply.
     * @param  User|null  $actor  The acting user when the caller is not authenticated via the request.
     * @return EconomicAccount The refreshed account with its payment methods loaded.
     */
    public function execute(EconomicAccount $account, EconomicAccountData $data, ?User $actor = null): EconomicAccount
    {
        $actor ??= auth()->user();

        if ($actor !== null && ! $account->canBeManagedBy($actor)) {
            throw ValidationException::withMessages([
                'account' => __('app.errors.permission_denied'),
            ]);
        }

        $householdId = $data->household_id_provided
            ? $data->household_id
            : $account->household_id;

        if ($householdId !== null && $householdId !== $account->household_id) {
            $isAdmin = $actor !== null && HouseholdMember::query()
                ->where('household_id', $householdId)
                ->where('user_id', $actor->id)
                ->where('role', 'admin')
                ->exists();

            if (! $isAdmin) {
                throw ValidationException::withMessages([
                    'household_id' => __('app.validation.household_admin_required'),
                ]);
            }
        }

        $availableCount = PaymentMethod::query()
            ->whereIn('id', $data->payment_method_ids)
            ->availableForAccountOwner($account->user_id)
            ->count();

        if ($availableCount !== count(array_unique($data->payment_method_ids))) {
            throw ValidationException::withMessages([
                'payment_method_ids' => __('app.validation.payment_method_not_available'),
            ]);
        }

        DB::transaction(function () use ($account, $data, $householdId): void {
            $account->update($data->toAttributes($account->user_id, $householdId));
            $account->paymentMethods()->sync($data->payment_method_ids);
        });

        return $account->refresh()->load('paymentMethods');
    }
}
