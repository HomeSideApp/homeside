<?php

namespace App\Actions\Economy;

use App\Models\EconomicAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deletes an economic account.
 */
final class DeleteEconomicAccount
{
    /**
     * Delete an account, detaching it from its historical transactions.
     *
     * The foreign key uses nullOnDelete, so the movement history survives the deletion while
     * losing the account reference.
     *
     * @param  EconomicAccount  $account  The account to delete.
     * @param  User|null  $actor  The acting user when the caller is not authenticated via the request.
     * @return void This action does not return a value.
     */
    public function execute(EconomicAccount $account, ?User $actor = null): void
    {
        $actor ??= auth()->user();

        if ($actor !== null && ! $account->canBeManagedBy($actor)) {
            throw ValidationException::withMessages([
                'account' => __('app.errors.permission_denied'),
            ]);
        }

        DB::transaction(function () use ($account): void {
            $account->transactions()->update(['account_id' => null]);
            $account->delete();
        });
    }
}
