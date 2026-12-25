<?php

namespace App\Services\Inventory;

use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Database\Eloquent\Collection;

/**
 * Resolves the household members that must receive inventory alerts.
 */
final class InventoryAlertRecipients
{
    /**
     * All members with inventory read access, optionally with a preferred responsible member first.
     *
     * @return Collection<int, User>
     */
    public function forHousehold(Household $household, ?string $preferredMemberId = null): Collection
    {
        $members = HouseholdMember::query()
            ->where('household_id', $household->id)
            ->with('user')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $access = app(HouseholdAccess::class);
        $ordered = [];
        $preferred = null;

        foreach ($members as $member) {
            $user = $member->user;
            if (! $user instanceof User) {
                continue;
            }
            if (! $access->allows($user, $household, 'inventory')) {
                continue;
            }
            if ($preferredMemberId !== null && $member->id === $preferredMemberId) {
                $preferred = $user;

                continue;
            }
            $ordered[$user->id] = $user;
        }

        if ($preferred !== null) {
            $ordered = [$preferred->id => $preferred] + $ordered;
        }

        return new Collection(array_values($ordered));
    }
}
