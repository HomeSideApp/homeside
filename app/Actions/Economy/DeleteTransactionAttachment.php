<?php

namespace App\Actions\Economy;

use App\Models\EconomicTransactionAttachment;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a transaction attachment and its stored files.
 */
final class DeleteTransactionAttachment
{
    /**
     * Remove the attachment record and the image it references.
     *
     * @param  EconomicTransactionAttachment  $attachment  The attachment to delete.
     * @return void This action does not return a value.
     */
    public function execute(EconomicTransactionAttachment $attachment): void
    {
        $transaction = $attachment->transaction()->first();

        if ($transaction?->isReadOnly() === true) {
            throw ValidationException::withMessages([
                'transaction' => __('app.validation.transaction_closed_cycle'),
            ]);
        }

        if (Storage::disk($attachment->disk)->exists($attachment->path)) {
            Storage::disk($attachment->disk)->delete($attachment->path);
        }

        $attachment->delete();
    }
}
