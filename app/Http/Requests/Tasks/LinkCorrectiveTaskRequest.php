<?php

namespace App\Http\Requests\Tasks;

use App\Models\Household;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Validation\Rule;

final class LinkCorrectiveTaskRequest extends TaskRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteModel('incident', Incident::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'task_id' => [
                'required',
                'uuid',
                Rule::exists('tasks', 'id')->where('household_id', $this->householdId()),
            ],
        ];
    }
}
