<?php

namespace App\Http\Requests\Tasks;

use App\Http\Requests\Tasks\Concerns\ValidatesTaskPayload;
use App\Models\Household;
use App\Models\TaskTemplate;
use App\Models\User;

final class CreateTasksFromTemplateRequest extends TaskRequest
{
    use ValidatesTaskPayload;

    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteModel('template', TaskTemplate::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->templateOverrideRules();
    }
}
