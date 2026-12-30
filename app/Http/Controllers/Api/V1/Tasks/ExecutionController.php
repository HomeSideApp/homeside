<?php

namespace App\Http\Controllers\Api\V1\Tasks;

use App\Actions\Tasks\CompleteTask;
use App\Actions\Tasks\DeleteTaskOccurrencePhoto;
use App\Actions\Tasks\FinalizeMaintenance;
use App\Actions\Tasks\PauseTaskExecution;
use App\Actions\Tasks\ResumeTaskExecution;
use App\Actions\Tasks\SetTaskExecutionStep;
use App\Actions\Tasks\StartTaskExecution;
use App\Actions\Tasks\UpdateTaskExecution;
use App\Actions\Tasks\UploadTaskOccurrencePhoto;
use App\Data\Tasks\FinalizeMaintenanceData;
use App\Data\Tasks\TaskExecutionProgressData;
use App\Http\Controllers\Api\V1\Tasks\Concerns\InteractsWithTasksApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\CompleteTaskRequest;
use App\Http\Requests\Tasks\DeleteTaskExecutionPhotoRequest;
use App\Http\Requests\Tasks\FinalizeTaskRequest;
use App\Http\Requests\Tasks\TaskOccurrenceActionRequest;
use App\Http\Requests\Tasks\UpdateTaskExecutionProgressRequest;
use App\Http\Requests\Tasks\UpdateTaskExecutionStepRequest;
use App\Http\Requests\Tasks\UploadTaskExecutionPhotoRequest;
use App\Http\Resources\Tasks\TaskOccurrencePhotoResource;
use App\Http\Resources\Tasks\TaskOccurrenceResource;
use App\Http\Resources\Tasks\TaskOccurrenceStepResource;
use App\Http\Resources\Tasks\TaskResource;
use App\Models\Household;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\TaskOccurrencePhoto;
use App\Services\Tasks\TaskExecutionProgress;
use App\Services\Tasks\TaskMaterialAvailability;
use App\Services\Tasks\TaskOccurrenceManager;
use App\Services\Tasks\TaskRecurrenceCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * API v1 parity for task/maintenance execution and finalization.
 */
final class ExecutionController extends Controller
{
    use InteractsWithTasksApi;

    public function show(Request $request, Household $household, Task $task): JsonResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $this->ensureActiveOccurrence($task);
        $task = $this->loadTaskDetail($task, $this->nullableString($request->query('occurrence_id')));
        $occurrence = $task->getRelation('activeOccurrence');

        return response()->json(['data' => $this->executionPayload($request, $task, $occurrence)]);
    }

    public function start(TaskOccurrenceActionRequest $request, Household $household, Task $task, StartTaskExecution $action): TaskOccurrenceResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $action->execute($task, $this->user($request), $this->nullableString($request->validated('occurrence_id')));

        $occurrence->wasRecentlyCreated = false;

        return new TaskOccurrenceResource($occurrence->load(['task', 'assignedMember.user']));
    }

    public function pause(TaskOccurrenceActionRequest $request, Household $household, Task $task, PauseTaskExecution $action): TaskOccurrenceResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $action->execute($task, $this->user($request), $this->nullableString($request->validated('occurrence_id')));

        $occurrence->wasRecentlyCreated = false;

        return new TaskOccurrenceResource($occurrence->load(['task', 'assignedMember.user']));
    }

    public function resume(TaskOccurrenceActionRequest $request, Household $household, Task $task, ResumeTaskExecution $action): TaskOccurrenceResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $action->execute($task, $this->user($request), $this->nullableString($request->validated('occurrence_id')));

        $occurrence->wasRecentlyCreated = false;

        return new TaskOccurrenceResource($occurrence->load(['task', 'assignedMember.user']));
    }

    public function complete(CompleteTaskRequest $request, Household $household, Task $task, CompleteTask $action): TaskOccurrenceResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $validated = $request->validated();
        $occurrence = $action->execute(
            $task,
            $this->user($request),
            $this->nullableString($validated['occurrence_id'] ?? null),
            isset($validated['completed_at']) ? Carbon::parse((string) $validated['completed_at']) : null,
            isset($validated['notes']) ? (string) $validated['notes'] : null,
        );

        $occurrence->wasRecentlyCreated = false;

        return new TaskOccurrenceResource($occurrence->load(['task', 'assignedMember.user', 'completedByMember.user', 'economicTransaction']));
    }

    public function finalizeShow(Request $request, Household $household, Task $task): JsonResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $this->ensureActiveOccurrence($task);
        $task = $this->loadTaskDetail($task, $this->nullableString($request->query('occurrence_id')));
        $occurrence = $task->getRelation('activeOccurrence');
        $reference = $occurrence instanceof TaskOccurrence ? $occurrence->due_date : Carbon::today();
        $next = app(TaskRecurrenceCalculator::class)->nextDate($task, $reference, Carbon::now());

        return response()->json(['data' => array_merge($this->executionPayload($request, $task, $occurrence), [
            'next_recurrence_date' => $next?->toDateString(),
        ])]);
    }

    public function finalize(FinalizeTaskRequest $request, Household $household, Task $task, FinalizeMaintenance $action): JsonResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $result = $action->execute($task, FinalizeMaintenanceData::fromArray($request->validated()), $this->user($request));
        $occurrence = $result->occurrence->load(['task', 'assignedMember.user', 'completedByMember.user', 'materials', 'photos', 'economicTransaction']);

        return response()->json(['data' => [
            'occurrence' => (new TaskOccurrenceResource($occurrence))->resolve($request),
            'next_occurrence' => $result->nextOccurrence !== null
                ? (new TaskOccurrenceResource($result->nextOccurrence->load('task')))->resolve($request)
                : null,
            'next_recurrence_date' => $result->nextRecurrenceDate?->toDateString(),
            'follow_up_task' => $result->followUpTask !== null
                ? (new TaskResource($this->loadTaskSummary($result->followUpTask)))->resolve($request)
                : null,
            'economic_transaction' => $result->transaction === null ? null : [
                'id' => $result->transaction->id,
                'title' => $result->transaction->title,
                'amount_minor' => $result->transaction->amount_minor,
                'currency' => $result->transaction->currency,
            ],
        ]]);
    }

    public function updateProgress(UpdateTaskExecutionProgressRequest $request, Household $household, Task $task, UpdateTaskExecution $action): TaskOccurrenceResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $action->execute($task, TaskExecutionProgressData::fromArray($request->validated()), $this->user($request));
        $occurrence->wasRecentlyCreated = false;

        return new TaskOccurrenceResource($occurrence->load(['task', 'assignedMember.user', 'occurrenceSteps', 'materials', 'photos']));
    }

    public function updateStep(UpdateTaskExecutionStepRequest $request, Household $household, Task $task, string $step, SetTaskExecutionStep $action): TaskOccurrenceStepResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $validated = $request->validated();
        $completed = $request->has('completed') ? $request->boolean('completed') : null;
        $occurrenceStep = $action->execute(
            $task,
            $step,
            $this->user($request),
            $completed,
            $this->nullableString($validated['occurrence_id'] ?? null),
        );
        $occurrenceStep->wasRecentlyCreated = false;

        return new TaskOccurrenceStepResource($occurrenceStep->load(['checklistStep', 'completedByMember.user']));
    }

    public function uploadPhoto(UploadTaskExecutionPhotoRequest $request, Household $household, Task $task, UploadTaskOccurrencePhoto $action): JsonResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $validated = $request->validated();
        $occurrenceId = $this->nullableString($validated['occurrence_id'] ?? null);
        $files = [];
        if ($request->hasFile('photo')) {
            $files[] = $request->file('photo');
        }
        foreach ((array) $request->file('photos', []) as $file) {
            if ($file !== null) {
                $files[] = $file;
            }
        }
        $firstPhoto = null;
        foreach ($files as $file) {
            $photo = $action->execute($task, $file, $this->user($request), $occurrenceId);
            $firstPhoto ??= $photo;
        }
        if ($firstPhoto === null) {
            abort(422, 'No photo uploaded.');
        }
        $firstPhoto->load(['occurrence', 'uploadedByMember']);

        return (new TaskOccurrencePhotoResource($firstPhoto))->response()->setStatusCode(201);
    }

    public function destroyPhoto(DeleteTaskExecutionPhotoRequest $request, Household $household, Task $task, TaskOccurrencePhoto $photo, DeleteTaskOccurrencePhoto $action): Response
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $photo->occurrence;
        abort_unless($occurrence->task_id === $task->id && $occurrence->household_id === $household->id, 404, 'Resource not found.');
        $action->execute($task, $photo, $this->user($request));

        return response()->noContent();
    }

    public function photo(Request $request, Household $household, Task $task, TaskOccurrencePhoto $photo): BinaryFileResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $photo->occurrence;
        abort_unless($occurrence->task_id === $task->id && $occurrence->household_id === $household->id, 404, 'Resource not found.');
        $disk = Storage::disk($photo->disk !== '' ? $photo->disk : 'local');
        abort_unless($disk->exists($photo->path), 404, 'Resource not found.');

        return response()->file($disk->path($photo->path), [
            'Content-Type' => $photo->mime ?? 'application/octet-stream',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function executionPayload(Request $request, Task $task, mixed $occurrence): array
    {
        $task->setAttribute('execution_progress', app(TaskExecutionProgress::class)->forTask($task, $occurrence instanceof TaskOccurrence ? $occurrence : null));

        return [
            'task' => (new TaskResource($task))->resolve($request),
            'occurrence' => $occurrence instanceof TaskOccurrence
                ? (new TaskOccurrenceResource($occurrence))->resolve($request)
                : null,
            'progress' => app(TaskExecutionProgress::class)->forTask($task, $occurrence instanceof TaskOccurrence ? $occurrence : null),
            'materials' => app(TaskMaterialAvailability::class)->forTask($task),
        ];
    }

    private function ensureActiveOccurrence(Task $task): void
    {
        $exists = TaskOccurrence::query()
            ->where('task_id', $task->id)
            ->whereIn('status', ['pending', 'in_progress', 'paused'])
            ->exists();
        if (! $exists && $task->recurrence_frequency === null) {
            app(TaskOccurrenceManager::class)->ensureInitialOccurrence($task);
        }
    }
}
