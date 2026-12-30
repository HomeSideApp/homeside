<?php

namespace App\Http\Requests\Tasks;

use App\Models\Household;
use App\Models\Incident;
use App\Models\User;

final class DeleteIncidentPhotoRequest extends TaskRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteModel('incident', Incident::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
