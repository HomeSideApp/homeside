<?php

namespace App\Actions\Tasks;

use App\Models\Incident;
use App\Models\Task;
use App\Models\User;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Links a corrective task to an incident without resolving the incident.
 */
final class LinkCorrectiveTask
{
    public function __construct(private readonly TasksGuard $guard) {}

    public function execute(Incident $incident, Task $task, User $actor): void
    {
        $this->guard->assertWrite($actor, $incident->household_id);
        if ($task->household_id !== $incident->household_id) {
            throw ValidationException::withMessages([
                'task' => 'The task does not belong to this household.',
            ]);
        }

        DB::transaction(function () use ($incident, $task): void {
            $incident->tasks()->syncWithoutDetaching([$task->id]);
            if ($task->incident_id === null) {
                $task->update(['incident_id' => $incident->id]);
            }
        });
    }
}
