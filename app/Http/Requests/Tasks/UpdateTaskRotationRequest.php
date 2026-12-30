<?php

namespace App\Http\Requests\Tasks;

use App\Models\Household;
use App\Models\Task;
use App\Models\User;
use Illuminate\Validation\Rule;

/**
 * Validation for updating an ordered task rotation and its next turn.
 */
final class UpdateTaskRotationRequest extends TaskRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteModel('task', Task::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $householdId = $this->householdId();
        $memberExists = Rule::exists('household_members', 'id')->where('household_id', $householdId);

        return [
            'member_ids' => ['required', 'array', 'max:50'],
            'member_ids.*' => ['required', 'uuid', 'distinct', $memberExists],
            'next_member_id' => ['nullable', 'uuid', $memberExists],
        ];
    }
}
