<?php

namespace App\Actions\Contacts;

use App\Data\Contacts\ContactData;
use App\Models\Contact;
use App\Models\Household;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Validation\ValidationException;

/**
 * Creates a minimal household contact from the task professional quick-create form.
 */
final class QuickCreateHouseholdContact
{
    public function __construct(private readonly SaveLocalContact $saveContact) {}

    /** @param array<string, mixed> $data */
    public function execute(Household $household, User $actor, array $data): Contact
    {
        if (! app(HouseholdAccess::class)->allows($actor, $household, 'contacts', true)) {
            throw ValidationException::withMessages([
                'professional_contact_id' => 'Contacts write access is required to create a professional contact.',
            ]);
        }

        $name = trim((string) ($data['display_name'] ?? $data['name'] ?? ''));
        if ($name === '') {
            throw ValidationException::withMessages([
                'new_professional_contact.display_name' => 'The contact name is required.',
            ]);
        }

        $type = isset($data['type']) && is_string($data['type']) && $data['type'] !== ''
            ? $data['type']
            : 'organization';

        $emails = [];
        $email = $data['email'] ?? null;
        if (is_string($email) && trim($email) !== '') {
            $emails[] = ['value' => trim($email), 'type' => 'work', 'preferred' => true];
        }

        $phones = [];
        $phone = $data['phone'] ?? null;
        if (is_string($phone) && trim($phone) !== '') {
            $phones[] = ['value' => trim($phone), 'type' => 'work', 'preferred' => true];
        }

        return $this->saveContact->execute(
            ContactData::fromArray([
                'household_id' => $household->id,
                'type' => $type,
                'display_name' => $name,
                'notes' => isset($data['notes']) ? (string) $data['notes'] : null,
                'emails' => $emails,
                'phones' => $phones,
            ], $household->id),
            $actor,
        );
    }
}
