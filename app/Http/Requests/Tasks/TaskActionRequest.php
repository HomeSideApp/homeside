<?php

namespace App\Http\Requests\Tasks;

use App\Models\Household;
use App\Models\Task;
use App\Models\User;

/**
 * Authorization-only precognition-safe request for task lifecycle actions.
 */
final class TaskActionRequest extends TaskRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteModel('task', Task::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
