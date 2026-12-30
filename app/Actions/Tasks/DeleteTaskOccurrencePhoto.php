<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use App\Models\TaskOccurrencePhoto;
use App\Models\User;
use App\Services\Tasks\TaskExecutionResolver;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a photo attached to a task occurrence.
 */
final class DeleteTaskOccurrencePhoto
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskExecutionResolver $executions,
    ) {}

    public function execute(Task $task, TaskOccurrencePhoto $photo, User $actor): void
    {
        $this->guard->assertWrite($actor, $task->household_id);
        $occurrence = $photo->occurrence;
        if ($occurrence->task_id !== $task->id) {
            throw ValidationException::withMessages([
                'photo' => __('tasks.validation.photo_not_in_task'),
            ]);
        }
        $this->executions->assertMutable($occurrence);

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
