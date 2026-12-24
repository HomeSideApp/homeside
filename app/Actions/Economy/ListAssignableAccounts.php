<?php

namespace App\Actions\Economy;

use App\Http\Resources\Economy\EconomicAccountResource;
use App\Models\EconomicAccount;
use App\Models\Household;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Http\Request;

/**
 * Lists the accounts assignable to an economic transaction in a given context.
 */
final class ListAssignableAccounts
{
    /**
     * List the active personal and household common accounts available to a user.
     *
     * Personal accounts are always available; household common accounts are included for the
     * routed household or, in the personal context, for every household where the user may
     * write economy data.
     *
     * @param  User  $user  The user whose accounts are resolved.
     * @param  Request  $request  The request used to resolve each serialized account.
     * @param  Household|null  $household  The household context, or null for the personal context.
     * @return array<int, array<string, mixed>> The serialized active accounts.
     */
    public function execute(User $user, Request $request, ?Household $household = null): array
    {
        if ($household !== null) {
            return (new ListAvailableAccounts)->execute($user, $request, $household);
        }

        $householdIds = app(HouseholdAccess::class)->householdIds($user, 'economy', true);

        $query = EconomicAccount::query()
            ->active()
            ->with('paymentMethods')
            ->where(function ($nested) use ($user, $householdIds): void {
                $nested->where(function ($personal) use ($user): void {
                    $personal->whereNull('household_id')->where('user_id', $user->id);
                });

                if ($householdIds !== []) {
                    $nested->orWhereIn('household_id', $householdIds);
                }
            })
            ->orderBy('name');

        return $query->get()
            ->map(fn (EconomicAccount $account): array => (new EconomicAccountResource($account))->resolve($request))
            ->all();
    }
}
