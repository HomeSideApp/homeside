<?php

namespace App\Http\Requests\Tasks;

use App\Models\Household;
use App\Models\Task;
use App\Models\User;

final class UpdateTaskExecutionProgressRequest extends TaskRequest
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
            'measurements' => ['sometimes', 'nullable', 'array'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
