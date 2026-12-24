<?php

namespace App\Actions\Economy;

use App\Models\EconomicTransaction;
use Illuminate\Validation\ValidationException;

/**
 * Deletes an economic transaction and its related records.
 */
final class DeleteEconomicTransaction
{
    /**
     * @param  EconomicTransaction  $transaction  The transaction to delete
     */
    public function execute(EconomicTransaction $transaction): void
    {
        if ($transaction->isReadOnly()) {
            throw ValidationException::withMessages([
                'transaction' => __('app.validation.transaction_closed_cycle'),
            ]);
        }

        $transaction->delete();
    }
}
