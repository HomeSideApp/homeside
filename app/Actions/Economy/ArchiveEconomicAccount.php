<?php

namespace App\Actions\Economy;

use App\Models\EconomicAccount;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Archives or restores an economic account.
 */
final class ArchiveEconomicAccount
{
    /**
     * Toggle the archived state of an account.
     *
     * Archiving hides the account from the active lists without losing the movements that
     * reference it, which is preferable to deleting history.
     *
     * @param  EconomicAccount  $account  The account to archive or restore.
     * @param  bool  $archived  True to archive the account, false to restore it.
     * @param  User|null  $actor  The acting user when the caller is not authenticated via the request.
     * @return EconomicAccount The refreshed account.
     */
    public function execute(EconomicAccount $account, bool $archived = true, ?User $actor = null): EconomicAccount
    {
        $actor ??= auth()->user();

        if ($actor !== null && ! $account->canBeManagedBy($actor)) {
            throw ValidationException::withMessages([
                'account' => __('app.errors.permission_denied'),
            ]);
        }

        $account->update(['archived_at' => $archived ? now() : null]);

        return $account->refresh();
    }
}
