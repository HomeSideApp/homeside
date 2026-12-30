<?php

namespace App\Http\Requests\Tasks;

use App\Models\Household;
use App\Models\Task;
use App\Models\User;

/**
 * Shared validation for execution/routine occurrence actions.
 */
final class TaskOccurrenceActionRequest extends TaskRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteModel('task', Task::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'occurrence_id' => ['nullable', 'uuid'],
            'completed_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
