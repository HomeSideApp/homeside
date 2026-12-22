<?php

namespace App\Actions\Households;

use App\Enums\InvitationStatus;
use App\Models\HouseholdInvitation;
use App\Models\User;

/**
 * Resends a pending or expired household invitation, renewing its expiry and
 * keeping the original token so previous links work again.
 */
final class ResendHouseholdInvitation
{
    public function __construct(private SendHouseholdInvitationNotification $notifications) {}

    /**
     * @param  HouseholdInvitation  $invitation  The invitation to resend
     * @param  User  $user  The user requesting the resend
     * @return HouseholdInvitation The refreshed invitation
     */
    public function execute(HouseholdInvitation $invitation, User $user): HouseholdInvitation
    {
        $household = $invitation->household()->firstOrFail();

        if (! $household->isAdmin($user)) {
            abort(403, __('app.errors.permission_denied'));
        }

        if ($invitation->status === InvitationStatus::Accepted || $invitation->isAccepted()) {
            abort(409, __('app.errors.invitation_already_processed'));
        }

        if ($invitation->status === InvitationStatus::Cancelled) {
            abort(409, __('app.errors.invitation_not_pending'));
        }

        $invitation->update([
            'status' => InvitationStatus::Pending,
            'expires_at' => now()->addDays(7),
        ]);

        $this->notifications->execute($invitation);

        $invitation->refresh();

        return $invitation->load(['household', 'inviter']);
    }
}
