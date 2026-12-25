<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\ReturnInventoryLoanData;
use App\Models\InventoryLoan;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registers a full or partial return of an active loan.
 */
final class ReturnInventoryLoan
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryLoan $loan, ReturnInventoryLoanData $data, User $actor): InventoryLoan
    {
        $item = $loan->item;
        $household = $this->guard->assertWrite($actor, $item->household_id);

        if ($loan->returned_at !== null) {
            throw ValidationException::withMessages([
                'loan' => __('inventory.validation.loan_already_returned'),
            ]);
        }

        $remaining = $loan->outstandingQuantity();
        $returnQuantity = $data->returnQuantity ?? $remaining;

        if ($returnQuantity <= 0 || $returnQuantity > $remaining + 0.0001) {
            throw ValidationException::withMessages([
                'return_quantity' => __('inventory.validation.invalid_return_quantity'),
            ]);
        }

        return DB::transaction(function () use ($loan, $item, $data, $actor, $household, $returnQuantity): InventoryLoan {
            $newReturned = round((float) $loan->returned_quantity + $returnQuantity, 2);
            $completed = $newReturned + 0.0001 >= (float) $loan->quantity;

            $loan->update([
                'returned_quantity' => $completed ? (float) $loan->quantity : $newReturned,
                'returned_at' => $completed ? now() : null,
                'notes' => $data->notes ?? $loan->notes,
            ]);

            $this->activity->execute(
                $household,
                $item,
                $completed ? 'loan.returned' : 'loan.partially_returned',
                $actor,
                __('inventory.activity.loan_returned', [
                    'item' => $item->name,
                    'borrower' => $loan->borrower_name,
                    'quantity' => $returnQuantity,
                ]),
                [
                    'loan_id' => $loan->id,
                    'quantity' => $returnQuantity,
                    'remaining' => round((float) $loan->quantity - $newReturned, 2),
                    'completed' => $completed,
                ],
            );

            return $loan->refresh()->load(['contact', 'item']);
        });
    }
}
