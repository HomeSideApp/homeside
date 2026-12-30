<?php

namespace App\Http\Requests\Tasks;

use App\Http\Requests\Tasks\Concerns\ValidatesTaskPayload;
use App\Models\Household;
use App\Models\Incident;
use App\Models\User;

final class ResolveIncidentRequest extends TaskRequest
{
    use ValidatesTaskPayload;

    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteModel('incident', Incident::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->resolveIncidentRules();
    }
}
