<?php

namespace App\Http\Requests\Tasks;

use App\Enums\Tasks\TaskResult;
use App\Http\Requests\Tasks\Concerns\ValidatesTaskPayload;
use App\Models\Household;
use App\Models\Task;
use App\Models\User;
use Illuminate\Validation\Rule;

final class CompleteTaskRequest extends TaskRequest
{
    use ValidatesTaskPayload;

    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteModel('task', Task::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $householdId = $this->householdId();

        return [
            'occurrence_id' => ['nullable', 'uuid'],
            'completed_at' => ['nullable', 'date'],
            'completed_by_member_id' => ['nullable', 'uuid', Rule::exists('household_members', 'id')->where('household_id', $householdId)],
            'notes' => ['nullable', 'string', 'max:5000'],
            'result' => ['nullable', Rule::enum(TaskResult::class)],
        ];
    }
}
