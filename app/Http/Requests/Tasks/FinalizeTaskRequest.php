<?php

namespace App\Http\Requests\Tasks;

use App\Http\Requests\Tasks\Concerns\ValidatesTaskPayload;
use App\Models\Household;
use App\Models\Task;
use App\Models\User;
use Illuminate\Validation\Validator;

final class FinalizeTaskRequest extends TaskRequest
{
    use ValidatesTaskPayload;

    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteModel('task', Task::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->finalizeRules();
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $task = $this->routeModel('task', Task::class);
            $measurements = $this->input('measurements');
            if ($task !== null && $task->measurement_mandatory
                && (! is_array($measurements) || $measurements === [])) {
                $validator->errors()->add('measurements', 'A measurement is required to finalize this intervention.');
            }
        }];
    }
}
