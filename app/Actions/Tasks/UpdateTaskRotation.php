<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use App\Models\User;
use App\Services\Tasks\TaskRotationManager;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Replaces a task rotation's ordered members and optionally moves the next turn.
 */
final class UpdateTaskRotation
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskRotationManager $rotations,
    ) {}

    /** @param list<string> $memberIds */
    public function execute(Task $task, array $memberIds, ?string $nextMemberId, User $actor): Task
    {
        $household = $this->guard->assertWrite($actor, $task->household_id);

        return DB::transaction(function () use ($task, $memberIds, $nextMemberId): Task {
            $rotation = $this->rotations->syncRotation($task, $memberIds);
            if ($rotation !== null && $nextMemberId !== null) {
                if (! in_array($nextMemberId, $memberIds, true)) {
                    throw ValidationException::withMessages([
                        'next_member_id' => 'The next member must belong to the rotation.',
                    ]);
                }
                $this->rotations->reassign($task, $nextMemberId);
            } elseif ($rotation !== null && $task->assigned_member_id === null) {
                $task->update(['assigned_member_id' => $rotation->next_member_id]);
            }

            return $task->refresh()->load(['rotation.members', 'assignedMember.user', 'occurrences']);
        });
    }
}
