<?php

namespace App\Actions\Households;

use App\Actions\Economy\AutoCloseCycleForMemberExit;
use App\Enums\HouseholdRole;
use App\Models\Household;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Removes the user's own membership from a household, protecting ownership and
 * the last remaining administrator.
 */
final class LeaveHousehold
{
    /**
     * @param  AutoCloseCycleForMemberExit  $autoCloseCycleForMemberExit  Closes the open settlement cycle before exit.
     */
    public function __construct(
        private readonly AutoCloseCycleForMemberExit $autoCloseCycleForMemberExit,
    ) {}

    /**
     * @param  Household  $household  The household the user is leaving
     * @param  User  $user  The user leaving the household
     */
    public function execute(Household $household, User $user): void
    {
        DB::transaction(function () use ($household, $user): void {
            $household = Household::query()->lockForUpdate()->findOrFail($household->id);
            $member = $household->members()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $member) {
                abort(403, __('app.errors.permission_denied'));
            }

            if ($household->owner_id === $user->id) {
                throw ValidationException::withMessages([
                    'leave' => __('app.permissions.owner_transfer_required'),
                ]);
            }

            if ($member->role === HouseholdRole::Admin) {
                $adminCount = $household->members()
                    ->where('role', HouseholdRole::Admin)
                    ->count();
                $otherMembers = $household->members()
                    ->where('user_id', '!=', $user->id)
                    ->exists();

                if ($adminCount <= 1 && $otherMembers) {
                    throw ValidationException::withMessages([
                        'leave' => __('app.errors.cannot_remove_only_admin'),
                    ]);
                }
            }

            $this->autoCloseCycleForMemberExit->execute($household, $member);

            $member->delete();

            if ($user->active_household_id === $household->id) {
                $nextHouseholdId = $user->householdMemberships()
                    ->where('household_id', '!=', $household->id)
                    ->orderBy('joined_at')
                    ->orderBy('id')
                    ->value('household_id');

                $user->update(['active_household_id' => $nextHouseholdId]);
            }
        }, 3);
    }
}
