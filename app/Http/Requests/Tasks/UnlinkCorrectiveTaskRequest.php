<?php

namespace App\Http\Requests\Tasks;

use App\Models\Household;
use App\Models\Incident;
use App\Models\Task;
use App\Models\User;

final class UnlinkCorrectiveTaskRequest extends TaskRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        if (! $this->authorizeRouteModel('incident', Incident::class, $household)) {
            return false;
        }

        return $this->authorizeRouteModel('task', Task::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
