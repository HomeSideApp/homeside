<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use App\Models\TaskOccurrencePhoto;
use App\Models\User;
use App\Services\Tasks\TaskExecutionResolver;
use App\Services\Tasks\TasksGuard;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores a photo attached to an in-progress task occurrence.
 */
final class UploadTaskOccurrencePhoto
{
    private const int MAX_BYTES = 10 * 1024 * 1024;

    /** @var list<string> */
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskExecutionResolver $executions,
    ) {}

    public function execute(Task $task, UploadedFile $file, User $actor, ?string $occurrenceId = null): TaskOccurrencePhoto
    {
        $this->guard->assertWrite($actor, $task->household_id);

        $mime = (string) $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'photos' => __('tasks.validation.unsupported_photo_type'),
            ]);
        }
        if ((int) $file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'photos' => __('tasks.validation.photo_too_large'),
            ]);
        }

        return DB::transaction(function () use ($task, $file, $actor, $occurrenceId, $mime): TaskOccurrencePhoto {
            $task->refresh();
            $occurrence = $this->executions->resolve($task, $occurrenceId);
            $this->executions->assertMutable($occurrence);

            $member = $this->guard->member($actor, $task->household);
            $extension = Str::lower($file->getClientOriginalExtension() ?: 'jpg');
            $directory = 'tasks/occurrences/'.$task->household_id.'/'.$occurrence->id;
            $filename = Str::uuid().'.'.$extension;
            $path = $file->storeAs($directory, $filename, 'local');
            $sortOrder = (int) TaskOccurrencePhoto::query()
                ->where('occurrence_id', $occurrence->id)
                ->max('sort_order') + 1;

            return TaskOccurrencePhoto::query()->create([
                'occurrence_id' => $occurrence->id,
                'disk' => 'local',
                'path' => $path !== false ? $path : $directory.'/'.$filename,
                'mime' => $mime,
                'size' => (int) $file->getSize(),
                'original_filename' => $file->getClientOriginalName(),
                'sort_order' => $sortOrder,
                'uploaded_by_member_id' => $member?->id,
            ])->load('uploadedByMember');
        });
    }
}
