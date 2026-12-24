<?php

namespace App\Actions\Economy;

use App\Data\Economy\EconomicAccountData;
use App\Models\EconomicAccount;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates an economic account owned by a user, either personal or household common.
 */
final class CreateEconomicAccount
{
    /**
     * Validate and persist a new economic account with its payment methods.
     *
     * Common accounts require the actor to be an administrator of the target household.
     * Selected payment methods must be global catalogue entries or owned by the creator.
     *
     * @param  EconomicAccountData  $data  The validated account data to persist.
     * @param  User  $user  The user that owns the new account.
     * @param  Household|null  $household  The household scope when creating a common account.
     * @return EconomicAccount The created account with its payment methods loaded.
     */
    public function execute(EconomicAccountData $data, User $user, ?Household $household = null): EconomicAccount
    {
        $householdId = $this->resolveHouseholdId($data, $household);

        if ($householdId !== null) {
            $this->assertHouseholdAdmin($householdId, $user);
        }

        $this->assertPaymentMethodsAreAvailable($data->payment_method_ids, $user);

        $account = DB::transaction(function () use ($data, $user, $householdId): EconomicAccount {
            $account = EconomicAccount::create($data->toAttributes($user->id, $householdId));
            $account->paymentMethods()->sync($data->payment_method_ids);

            return $account;
        });

        return $account->load('paymentMethods');
    }

    /**
     * Resolve and validate the household scope of the new account.
     *
     * @param  EconomicAccountData  $data  The validated account data.
     * @param  Household|null  $household  The routed household, if any.
     * @return string|null The household identifier for a common account, or null for personal.
     */
    private function resolveHouseholdId(EconomicAccountData $data, ?Household $household): ?string
    {
        if ($household !== null && $data->household_id !== null && $data->household_id !== $household->id) {
            throw ValidationException::withMessages([
                'household_id' => __('app.validation.common_account_wrong_household'),
            ]);
        }

        $householdId = $data->household_id ?? $household?->id;

        if ($householdId !== null && ! Household::query()->whereKey($householdId)->exists()) {
            throw ValidationException::withMessages([
                'household_id' => __('app.validation.household_not_found'),
            ]);
        }

        return $householdId;
    }

    /**
     * Assert that the user administers the target household.
     *
     * @param  string  $householdId  The target household identifier.
     * @param  User  $user  The acting user.
     * @return void This method does not return a value.
     */
    private function assertHouseholdAdmin(string $householdId, User $user): void
    {
        $isAdmin = HouseholdMember::query()
            ->where('household_id', $householdId)
            ->where('user_id', $user->id)
            ->where('role', 'admin')
            ->exists();

        if (! $isAdmin) {
            throw ValidationException::withMessages([
                'household_id' => __('app.validation.household_admin_required'),
            ]);
        }
    }

    /**
     * Assert that every selected payment method is available to the user.
     *
     * @param  array<int, string>  $paymentMethodIds  The selected payment method identifiers.
     * @param  User  $user  The user that will own the account.
     * @return void This method does not return a value.
     *
     * @throws ValidationException When a method does not exist or belongs to another user.
     */
    private function assertPaymentMethodsAreAvailable(array $paymentMethodIds, User $user): void
    {
        $availableCount = PaymentMethod::query()
            ->whereIn('id', $paymentMethodIds)
            ->visibleTo($user->id)
            ->count();

        if ($availableCount !== count(array_unique($paymentMethodIds))) {
            throw ValidationException::withMessages([
                'payment_method_ids' => __('app.validation.payment_method_not_available'),
            ]);
        }
    }
}
