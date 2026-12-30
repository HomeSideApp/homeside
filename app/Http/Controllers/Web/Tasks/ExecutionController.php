<?php

namespace App\Http\Controllers\Web\Tasks;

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
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Tasks\Concerns\InteractsWithTasksWeb;
use App\Http\Requests\Tasks\CompleteTaskRequest;
use App\Http\Requests\Tasks\DeleteTaskExecutionPhotoRequest;
use App\Http\Requests\Tasks\FinalizeTaskRequest;
use App\Http\Requests\Tasks\TaskOccurrenceActionRequest;
use App\Http\Requests\Tasks\UpdateTaskExecutionProgressRequest;
use App\Http\Requests\Tasks\UpdateTaskExecutionStepRequest;
use App\Http\Requests\Tasks\UploadTaskExecutionPhotoRequest;
use App\Http\Resources\Tasks\TaskOccurrenceResource;
use App\Http\Resources\Tasks\TaskResource;
use App\Models\Household;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\TaskOccurrencePhoto;
use App\Services\Tasks\TaskExecutionProgress;
use App\Services\Tasks\TaskMaterialAvailability;
use App\Services\Tasks\TaskOccurrenceManager;
use App\Services\Tasks\TaskRecurrenceCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Renders task/maintenance execution and finalization pages and handles execution actions.
 */
final class ExecutionController extends Controller
{
    use InteractsWithTasksWeb;

    public function show(Request $request, Household $household, Task $task): Response
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $user = $this->user($request);
        $props = $this->props();
        $occurrenceId = $props->stringOrNull($request->query('occurrence_id'));
        $this->ensureActiveOccurrence($task);
        $task = $this->loadTaskDetail($task, $occurrenceId);
        $occurrence = $task->getRelation('activeOccurrence');
        $progress = app(TaskExecutionProgress::class)->forTask($task, $occurrence instanceof TaskOccurrence ? $occurrence : null);
        $task->setAttribute('execution_progress', $progress);

        return Inertia::render('tasks/Executions/Show', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [
                ['title' => $task->title, 'href' => route('households.tasks.show', [$household, $task])],
                ['title' => 'Ejecución'],
            ])),
            'task' => (new TaskResource($task))->resolve($request),
            'occurrence' => $occurrence instanceof TaskOccurrence
                ? (new TaskOccurrenceResource($occurrence))->resolve($request)
                : null,
            'progress' => $progress,
            'materials' => app(TaskMaterialAvailability::class)->forTask($task),
            'incident_options' => $props->openIncidents($household),
            'inventory_item_url' => $task->inventory_item_id !== null
                ? route('households.inventory.items.show', [$household, $task->inventory_item_id])
                : null,
            'options' => $props->formOptions($household, $user, $request, true),
        ]);
    }

    public function start(TaskOccurrenceActionRequest $request, Household $household, Task $task, StartTaskExecution $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $action->execute($task, $this->user($request), $this->nullableString($request->validated('occurrence_id')));
        $this->flashToast(__('tasks.toasts.execution_started'));

        return to_route('households.tasks.executions.show', [$household, $task, 'occurrence_id' => $occurrence->id]);
    }

    public function pause(TaskOccurrenceActionRequest $request, Household $household, Task $task, PauseTaskExecution $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $action->execute($task, $this->user($request), $this->nullableString($request->validated('occurrence_id')));
        $this->flashToast(__('tasks.toasts.execution_paused'));

        return to_route('households.tasks.executions.show', [$household, $task, 'occurrence_id' => $occurrence->id]);
    }

    public function resume(TaskOccurrenceActionRequest $request, Household $household, Task $task, ResumeTaskExecution $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $action->execute($task, $this->user($request), $this->nullableString($request->validated('occurrence_id')));
        $this->flashToast(__('tasks.toasts.execution_resumed'));

        return to_route('households.tasks.executions.show', [$household, $task, 'occurrence_id' => $occurrence->id]);
    }

    public function complete(CompleteTaskRequest $request, Household $household, Task $task, CompleteTask $action): RedirectResponse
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
        $this->flashToast(__('tasks.toasts.execution_completed'));

        return to_route('households.tasks.history.show', [$household, $occurrence]);
    }

    public function finalizeShow(Request $request, Household $household, Task $task): Response
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $user = $this->user($request);
        $props = $this->props();
        $occurrenceId = $props->stringOrNull($request->query('occurrence_id'));
        $this->ensureActiveOccurrence($task);
        $task = $this->loadTaskDetail($task, $occurrenceId);
        $occurrence = $task->getRelation('activeOccurrence');
        $progress = app(TaskExecutionProgress::class)->forTask($task, $occurrence instanceof TaskOccurrence ? $occurrence : null);
        $task->setAttribute('execution_progress', $progress);
        $reference = $occurrence instanceof TaskOccurrence ? $occurrence->due_date : Carbon::today();
        $nextDate = app(TaskRecurrenceCalculator::class)->nextDate($task, $reference, Carbon::now());

        return Inertia::render('tasks/Executions/Finalize', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [
                ['title' => $task->title, 'href' => route('households.tasks.show', [$household, $task])],
                ['title' => 'Finalizar intervención'],
            ])),
            'task' => (new TaskResource($task))->resolve($request),
            'occurrence' => $occurrence instanceof TaskOccurrence
                ? (new TaskOccurrenceResource($occurrence))->resolve($request)
                : null,
            'progress' => $progress,
            'materials' => app(TaskMaterialAvailability::class)->forTask($task),
            'next_recurrence_date' => $nextDate?->toDateString(),
            'options' => $props->formOptions($household, $user, $request, true),
        ]);
    }

    public function finalize(FinalizeTaskRequest $request, Household $household, Task $task, FinalizeMaintenance $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $result = $action->execute($task, FinalizeMaintenanceData::fromArray($request->validated()), $this->user($request));
        $this->flashToast(__('tasks.toasts.maintenance_finalized'));

        return to_route('households.tasks.history.show', [$household, $result->occurrence]);
    }

    public function updateProgress(UpdateTaskExecutionProgressRequest $request, Household $household, Task $task, UpdateTaskExecution $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $action->execute($task, TaskExecutionProgressData::fromArray($request->validated()), $this->user($request));
        $this->flashToast(__('tasks.toasts.execution_progress_saved'));

        return to_route('households.tasks.executions.show', [$household, $task, 'occurrence_id' => $occurrence->id]);
    }

    public function updateStep(UpdateTaskExecutionStepRequest $request, Household $household, Task $task, string $step, SetTaskExecutionStep $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $validated = $request->validated();
        $completed = $request->has('completed') ? $request->boolean('completed') : null;
        $stepResult = $action->execute(
            $task,
            $step,
            $this->user($request),
            $completed,
            $this->nullableString($validated['occurrence_id'] ?? null),
        );
        $this->flashToast(__($stepResult->completed_at !== null ? 'tasks.toasts.step_completed' : 'tasks.toasts.step_reopened'));

        return to_route('households.tasks.executions.show', [$household, $task, 'occurrence_id' => $stepResult->occurrence_id]);
    }

    public function uploadPhoto(UploadTaskExecutionPhotoRequest $request, Household $household, Task $task, UploadTaskOccurrencePhoto $action): RedirectResponse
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
        $this->flashToast(__('tasks.toasts.execution_photo_uploaded'));

        return to_route('households.tasks.executions.show', [
            'household' => $household,
            'task' => $task,
            'occurrence_id' => $firstPhoto->occurrence_id ?? $occurrenceId,
        ]);
    }

    public function destroyPhoto(DeleteTaskExecutionPhotoRequest $request, Household $household, Task $task, TaskOccurrencePhoto $photo, DeleteTaskOccurrencePhoto $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $photo->occurrence;
        abort_unless($occurrence->task_id === $task->id && $occurrence->household_id === $household->id, 404);
        $occurrenceId = $photo->occurrence_id;
        $action->execute($task, $photo, $this->user($request));
        $this->flashToast(__('tasks.toasts.execution_photo_deleted'));

        return to_route('households.tasks.executions.show', [$household, $task, 'occurrence_id' => $occurrenceId]);
    }

    public function photo(Request $request, Household $household, Task $task, TaskOccurrencePhoto $photo): BinaryFileResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $photo->occurrence;
        abort_unless($occurrence->task_id === $task->id && $occurrence->household_id === $household->id, 404);
        $disk = Storage::disk($photo->disk !== '' ? $photo->disk : 'local');
        abort_unless($disk->exists($photo->path), 404);

        return response()->file($disk->path($photo->path), [
            'Content-Type' => $photo->mime ?? 'application/octet-stream',
        ]);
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

    private function nullableString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
