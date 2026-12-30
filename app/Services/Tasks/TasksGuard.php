<?php

namespace App\Services\Tasks;

use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Authorization and household resolution guard for the tasks domain.
 */
final class TasksGuard
{
    public function assertWrite(User $actor, Household|string $household): Household
    {
        $model = $this->resolveHousehold($household);

        if (! app(HouseholdAccess::class)->allows($actor, $model, 'tasks', true)) {
            throw new AuthorizationException('Tasks write access is required.');
        }

        return $model;
    }

    public function assertRead(User $actor, Household|string $household): Household
    {
        $model = $this->resolveHousehold($household);

        if (! app(HouseholdAccess::class)->allows($actor, $model, 'tasks')) {
            throw new AuthorizationException('Tasks read access is required.');
        }

        return $model;
    }

    public function resolveHousehold(Household|string $household): Household
    {
        if ($household instanceof Household) {
            return $household;
        }

        return Household::query()->findOrFail($household);
    }

    public function member(User $actor, Household $household): ?HouseholdMember
    {
        return HouseholdMember::query()
            ->where('household_id', $household->id)
            ->where('user_id', $actor->id)
            ->first();
    }

    public function assertMember(User $actor, Household $household): HouseholdMember
    {
        $member = $this->member($actor, $household);

        if ($member === null) {
            throw ValidationException::withMessages([
                'actor' => 'The acting user is not a member of this household.',
            ]);
        }

        return $member;
    }

    public function assertHouseholdMember(Household $household, ?string $memberId, string $field): void
    {
        if ($memberId === null) {
            return;
        }

        $exists = HouseholdMember::query()
            ->where('household_id', $household->id)
            ->whereKey($memberId)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                $field => 'The selected member does not belong to this household.',
            ]);
        }
    }
}
