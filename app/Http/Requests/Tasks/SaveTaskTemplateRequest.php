<?php

namespace App\Http\Requests\Tasks;

use App\Http\Requests\Tasks\Concerns\ValidatesTaskPayload;
use App\Models\Household;
use App\Models\TaskTemplate;
use App\Models\User;

final class SaveTaskTemplateRequest extends TaskRequest
{
    use ValidatesTaskPayload;

    protected function authorizeResource(User $user, Household $household): bool
    {
        $template = $this->routeModel('template', TaskTemplate::class);
        if ($template !== null) {
            return $template->household_id === $household->id;
        }

        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->templateRules();
    }
}
