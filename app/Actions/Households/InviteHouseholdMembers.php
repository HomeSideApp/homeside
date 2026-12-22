<?php

namespace App\Actions\Households;

use App\Data\Households\InviteMemberData;
use App\Enums\HouseholdAccessProfile;
use App\Models\Household;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Invites a list of emails to a household with the default Member profile,
 * collecting warnings for the emails that cannot be invited.
 */
final class InviteHouseholdMembers
{
    public function __construct(private InviteMember $inviteMember) {}

    /**
     * @param  array<int, string>  $emails  The email addresses to invite
     * @param  Household  $household  The household the invitations belong to
     * @param  User  $inviter  The user sending the invitations
     * @return array<int, array{type: string, email: string, message: string, severity: string}>
     */
    public function execute(array $emails, Household $household, User $inviter): array
    {
        $warnings = [];

        foreach ($emails as $email) {
            try {
                $this->inviteMember->execute(
                    new InviteMemberData(
                        email: $email,
                        access: HouseholdAccessProfile::attributes([
                            'access_profile' => HouseholdAccessProfile::Member->value,
                        ]),
                    ),
                    $household,
                    $inviter,
                );
            } catch (ValidationException $exception) {
                $message = collect($exception->errors())->flatten()->first()
                    ?? $exception->getMessage();

                $warnings[] = [
                    'type' => 'invitation',
                    'email' => $email,
                    'message' => (string) $message,
                    'severity' => 'warning',
                ];
            }
        }

        return $warnings;
    }
}
