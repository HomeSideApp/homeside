<?php

namespace App\Data\Inventory;

use Illuminate\Support\Carbon;

final readonly class CreateInventoryLoanData
{
    /** @param array{name: string, phone: ?string, email: ?string}|null $newContact */
    public function __construct(
        public ?string $contactId,
        public ?string $borrowerName,
        public ?array $newContact,
        public float $quantity,
        public Carbon $loanedAt,
        public ?Carbon $expectedReturnAt,
        public ?string $notes,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $newContact = null;
        if (isset($data['new_contact']) && is_array($data['new_contact'])) {
            $newContact = [
                'name' => trim((string) ($data['new_contact']['name'] ?? '')),
                'phone' => isset($data['new_contact']['phone']) ? trim((string) $data['new_contact']['phone']) : null,
                'email' => isset($data['new_contact']['email']) ? trim((string) $data['new_contact']['email']) : null,
            ];
        }

        return new self(
            contactId: isset($data['contact_id']) ? (string) $data['contact_id'] : null,
            borrowerName: isset($data['borrower_name']) ? trim((string) $data['borrower_name']) : null,
            newContact: $newContact,
            quantity: (float) $data['quantity'],
            loanedAt: isset($data['loaned_at']) ? Carbon::parse($data['loaned_at']) : Carbon::today(),
            expectedReturnAt: isset($data['expected_return_at']) ? Carbon::parse($data['expected_return_at']) : null,
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
        );
    }
}
