<?php

namespace App\Http\Requests\Tasks;

use App\Http\Requests\Tasks\Concerns\ValidatesTaskPayload;
use App\Models\Household;
use App\Models\Task;
use App\Models\User;
use Illuminate\Validation\Validator;

final class UpdateTaskRequest extends TaskRequest
{
    use ValidatesTaskPayload;

    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteModel('task', Task::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->taskRules();
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $this->validateTaskPayload($validator);
        }];
    }
}
