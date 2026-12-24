<?php

namespace App\Actions\Economy;

use App\Http\Resources\Economy\EconomicAccountResource;
use App\Models\EconomicAccount;
use App\Models\Household;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Lists the accounts a user may assign to an economic transaction.
 *
 * Personal context only exposes the user's own personal accounts; a household context also
 * includes that household's common accounts.
 */
final class ListAvailableAccounts
{
    /**
     * List the active accounts available in the requested context, ordered by name.
     *
     * @param  User  $user  The user whose accounts are resolved.
     * @param  Request  $request  The request used to resolve each serialized account.
     * @param  Household|null  $household  The household context, or null for the personal context.
     * @return array<int, array<string, mixed>> The serialized active accounts available to the user.
     */
    public function execute(User $user, Request $request, ?Household $household = null): array
    {
        $query = EconomicAccount::query()
            ->active()
            ->with('paymentMethods');

        if ($household !== null) {
            $query->where(function ($nested) use ($user, $household): void {
                $nested->where(function ($personal) use ($user): void {
                    $personal->whereNull('household_id')->where('user_id', $user->id);
                })->orWhere('household_id', $household->id);
            });
        } else {
            $query->ownedBy($user->id)->whereNull('household_id');
        }

        return $query
            ->orderBy('name')
            ->get()
            ->map(fn (EconomicAccount $account): array => (new EconomicAccountResource($account))->resolve($request))
            ->all();
    }
}
