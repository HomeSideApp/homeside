<?php

namespace App\Actions\Tasks;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\User;
use App\Services\Tasks\TasksGuard;
use Illuminate\Validation\ValidationException;

/**
 * Deletes an open incident that has no linked corrective tasks.
 */
final class DeleteIncident
{
    public function __construct(private readonly TasksGuard $guard) {}

    public function execute(Incident $incident, User $actor): void
    {
        $this->guard->assertWrite($actor, $incident->household_id);
        $incident->refresh();

        if ($incident->status === IncidentStatus::Resolved) {
            throw ValidationException::withMessages([
                'incident' => 'Resolved incidents cannot be deleted.',
            ]);
        }
        if ($incident->tasks()->exists()) {
            throw ValidationException::withMessages([
                'incident' => 'Unlink the corrective tasks before deleting this incident.',
            ]);
        }

        $incident->delete();
    }
}
