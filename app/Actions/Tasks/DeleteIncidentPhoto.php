<?php

namespace App\Actions\Tasks;

use App\Models\Incident;
use App\Models\IncidentPhoto;
use App\Models\User;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a photo from an incident and removes its private stored file.
 */
final class DeleteIncidentPhoto
{
    public function __construct(private readonly TasksGuard $guard) {}

    public function execute(Incident $incident, IncidentPhoto $photo, User $actor): void
    {
        $this->guard->assertWrite($actor, $incident->household_id);
        if ($photo->incident_id !== $incident->id) {
            throw ValidationException::withMessages([
                'photo' => __('tasks.validation.photo_not_in_incident'),
            ]);
        }

        DB::transaction(function () use ($photo): void {
            $disk = $photo->disk !== '' ? $photo->disk : 'local';
            $path = $photo->path;
            $photo->delete();
            if (Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }
        });
    }
}
