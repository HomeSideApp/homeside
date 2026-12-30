<?php

namespace App\Http\Requests\Tasks;

use App\Models\Household;
use App\Models\Task;
use App\Models\User;

final class UploadTaskExecutionPhotoRequest extends TaskRequest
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
            'photo' => ['nullable', 'required_without:photos', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'photos' => ['nullable', 'required_without:photo', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
