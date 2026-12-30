<?php

namespace App\Actions\Tasks;

use App\Data\Tasks\TaskCommentData;
use App\Models\Household;
use App\Models\Incident;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use App\Services\Tasks\TasksGuard;
use Illuminate\Validation\ValidationException;

/**
 * Creates a threaded comment on a task or an incident.
 */
final class CreateTaskComment
{
    public function __construct(private readonly TasksGuard $guard) {}

    public function execute(Household $household, Task|Incident $target, TaskCommentData $data, User $actor): TaskComment
    {
        $this->guard->assertWrite($actor, $household->id);
        if ($target->household_id !== $household->id) {
            throw ValidationException::withMessages(['target' => 'The comment target does not belong to this household.']);
        }
        if ($data->body === '') {
            throw ValidationException::withMessages(['body' => 'The comment body is required.']);
        }

        $parent = null;
        if ($data->parentId !== null) {
            $parent = TaskComment::query()
                ->whereKey($data->parentId)
                ->where('household_id', $household->id)
                ->first();
            if ($parent === null
                || ($target instanceof Task && $parent->task_id !== $target->id)
                || ($target instanceof Incident && $parent->incident_id !== $target->id)) {
                throw ValidationException::withMessages(['parent_id' => 'The parent comment belongs to another thread.']);
            }
        }

        $member = $this->guard->member($actor, $household);

        return TaskComment::query()->create([
            'household_id' => $household->id,
            'task_id' => $target instanceof Task ? $target->id : null,
            'incident_id' => $target instanceof Incident ? $target->id : null,
            'parent_id' => $parent?->id,
            'author_member_id' => $member?->id,
            'body' => $data->body,
        ])->load(['authorMember.user', 'replies']);
    }
}
