<?php

namespace App\Http\Requests\Tasks;

use App\Models\Household;
use App\Models\Incident;
use App\Models\User;

final class UploadIncidentPhotosRequest extends TaskRequest
{
    protected function authorizeResource(User $user, Household $household): bool
    {
        return $this->authorizeRouteModel('incident', Incident::class, $household);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'photo' => ['nullable', 'required_without:photos', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'photos' => ['nullable', 'required_without:photo', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
