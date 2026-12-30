<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use App\Models\User;
use App\Services\Tasks\TaskRotationManager;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Facades\DB;

/**
 * Reassigns a task and its active occurrences, keeping a rotation pointer in sync.
 */
final class ReassignTask
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskRotationManager $rotations,
    ) {}

    public function execute(Task $task, string $memberId, User $actor): Task
    {
        $household = $this->guard->assertWrite($actor, $task->household_id);
        $this->guard->assertHouseholdMember($household, $memberId, 'assigned_member_id');

        return DB::transaction(function () use ($task, $memberId): Task {
            $this->rotations->reassign($task, $memberId);

            return $task->refresh()->load(['rotation.members', 'occurrences']);
        });
    }
}
