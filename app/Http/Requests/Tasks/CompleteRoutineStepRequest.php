<?php

namespace App\Http\Requests\Tasks;

use App\Models\Household;
use App\Models\Task;
use App\Models\User;

/**
 * Validation for marking a routine checklist step completed.
 */
final class CompleteRoutineStepRequest extends TaskRequest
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
        ];
    }
}
