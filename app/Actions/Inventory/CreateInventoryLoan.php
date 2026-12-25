<?php

namespace App\Actions\Inventory;

use App\Actions\Contacts\SaveLocalContact;
use App\Data\Contacts\ContactData;
use App\Data\Inventory\CreateInventoryLoanData;
use App\Models\Contact;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates an inventory loan for a contact, a free-text borrower or a quick-created personal contact.
 */
final class CreateInventoryLoan
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly SaveLocalContact $saveContact,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryItem $item, CreateInventoryLoanData $data, User $actor): InventoryLoan
    {
        $household = $this->guard->assertWrite($actor, $item->household_id);

        if ($item->isArchived()) {
            throw ValidationException::withMessages([
                'item' => __('inventory.validation.loan_item_archived'),
            ]);
        }

        if ($data->quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => __('inventory.validation.quantity_must_be_positive'),
            ]);
        }

        $available = $this->availableQuantity($item);
        if ($data->quantity > $available + 0.0001) {
            throw ValidationException::withMessages([
                'quantity' => __('inventory.validation.insufficient_available'),
            ]);
        }

        if ($data->expectedReturnAt !== null && $data->expectedReturnAt->lt($data->loanedAt)) {
            throw ValidationException::withMessages([
                'expected_return_at' => __('inventory.validation.expected_return_before_loan'),
            ]);
        }

        if ($data->contactId !== null && $data->newContact !== null) {
            throw ValidationException::withMessages([
                'borrower_name' => __('inventory.validation.loan_borrower_conflict'),
            ]);
        }

        return DB::transaction(function () use ($item, $data, $household, $actor): InventoryLoan {
            $contactId = $data->contactId;
            $borrowerName = $data->borrowerName;
            $createdContact = false;

            if ($data->contactId !== null) {
                $contact = Contact::query()->visibleTo($actor)->find($data->contactId);
                if ($contact === null) {
                    throw ValidationException::withMessages([
                        'contact_id' => __('inventory.validation.loan_contact_invalid'),
                    ]);
                }
                $contactId = $contact->id;
                $borrowerName = $borrowerName !== null && $borrowerName !== '' ? $borrowerName : $contact->display_name;
            } elseif ($data->newContact !== null) {
                $name = $data->newContact['name'];
                if ($name === '') {
                    throw ValidationException::withMessages([
                        'new_contact.name' => __('inventory.validation.loan_new_contact_name_required'),
                    ]);
                }
                $emails = [];
                if ($data->newContact['email'] !== null && $data->newContact['email'] !== '') {
                    $emails[] = ['value' => $data->newContact['email'], 'type' => 'home', 'preferred' => true];
                }
                $phones = [];
                if ($data->newContact['phone'] !== null && $data->newContact['phone'] !== '') {
                    $phones[] = ['value' => $data->newContact['phone'], 'type' => 'mobile', 'preferred' => true];
                }
                $contact = $this->saveContact->execute(ContactData::fromArray([
                    'type' => 'person',
                    'display_name' => $name,
                    'emails' => $emails,
                    'phones' => $phones,
                ]), $actor);
                $contactId = $contact->id;
                $borrowerName = $name;
                $createdContact = true;
            }

            if ($borrowerName === null || $borrowerName === '') {
                throw ValidationException::withMessages([
                    'borrower_name' => __('inventory.validation.loan_borrower_required'),
                ]);
            }

            $loan = InventoryLoan::query()->create([
                'inventory_item_id' => $item->id,
                'quantity' => $data->quantity,
                'contact_id' => $contactId,
                'borrower_name' => $borrowerName,
                'loaned_at' => $data->loanedAt,
                'expected_return_at' => $data->expectedReturnAt,
                'returned_quantity' => 0,
                'returned_at' => null,
                'notes' => $data->notes,
                'created_by' => $actor->id,
            ]);

            $this->activity->execute($household, $item, 'loan.created', $actor, __('inventory.activity.loan_created', [
                'item' => $item->name,
                'borrower' => $borrowerName,
            ]), [
                'loan_id' => $loan->id,
                'quantity' => $data->quantity,
                'contact_id' => $contactId,
                'new_contact_created' => $createdContact,
            ]);

            return $loan->refresh()->load(['contact', 'item']);
        });
    }

    private function availableQuantity(InventoryItem $item): float
    {
        $loaned = 0.0;
        foreach ($item->loans()->whereNull('returned_at')->get() as $loan) {
            $loaned += $loan->outstandingQuantity();
        }

        return round($item->totalStock() - $loaned, 2);
    }
}
