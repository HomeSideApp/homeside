<?php

namespace App\Actions\Households;

use App\Models\HouseholdInvitation;
use App\Models\User;
use App\Notifications\HouseholdInvitationNotification;
use App\Notifications\HouseholdInviteNewUserNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Sends the invitation notification that matches the invitee: existing users
 * receive the household invitation, while unknown emails get a temporary
 * account and the new-user invitation so they can complete registration.
 */
final class SendHouseholdInvitationNotification
{
    public function execute(HouseholdInvitation $invitation): void
    {
        $existingUser = User::where('email', $invitation->email)->first();

        if ($existingUser) {
            $existingUser->notify(new HouseholdInvitationNotification($invitation));

            return;
        }

        $newUser = User::create([
            'name' => $invitation->email,
            'email' => $invitation->email,
            'password' => Hash::make(Str::random(16)),
            'can_create_households_override' => false,
        ]);
        $newUser->assignRole('user');

        $newUser->notify(new HouseholdInviteNewUserNotification($invitation));
    }
}
