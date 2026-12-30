<?php

namespace App\Http\Controllers\Web\Tasks;

use App\Actions\Tasks\ArchiveTask;
use App\Actions\Tasks\CancelTask;
use App\Actions\Tasks\CompleteTask;
use App\Actions\Tasks\CreateTask;
use App\Actions\Tasks\DuplicateTask;
use App\Actions\Tasks\PauseTask;
use App\Actions\Tasks\ReassignTask;
use App\Actions\Tasks\RescheduleTask;
use App\Actions\Tasks\ResumeTask;
use App\Actions\Tasks\StartTask;
use App\Actions\Tasks\UpdateTask;
use App\Actions\Tasks\UpdateTaskRotation;
use App\Data\Tasks\TaskData;
use App\Data\Tasks\TaskRescheduleData;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Tasks\Concerns\InteractsWithTasksWeb;
use App\Http\Requests\Tasks\CompleteTaskRequest;
use App\Http\Requests\Tasks\ReassignTaskRequest;
use App\Http\Requests\Tasks\RescheduleTaskRequest;
use App\Http\Requests\Tasks\StoreTaskRequest;
use App\Http\Requests\Tasks\TaskActionRequest;
use App\Http\Requests\Tasks\TaskOccurrenceActionRequest;
use App\Http\Requests\Tasks\UpdateTaskRequest;
use App\Http\Requests\Tasks\UpdateTaskRotationRequest;
use App\Http\Resources\Tasks\TaskResource;
use App\Models\Household;
use App\Models\Task;
use App\Models\TaskDocument;
use App\Services\Tasks\TaskCalendarQuery;
use App\Services\Tasks\TaskHubQuery;
use App\Services\Tasks\TaskRecurrenceCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Handles the tasks hub, unified task form, task detail and task lifecycle mutations.
 */
final class TaskController extends Controller
{
    use InteractsWithTasksWeb;

    public function index(Request $request, Household $household, TaskHubQuery $hub): Response
    {
        $user = $this->user($request);
        $props = $this->props();
        $filters = $props->hubFilters($request);
        $summary = $hub->summary($household, $filters, $user, Carbon::today());

        return Inertia::render('tasks/Index', [
            ...$props->layout($household, $user, $props->breadcrumbs($household)),
            ...$summary,
            'filters' => $filters,
            'members' => $props->members($household, $request),
            'categories' => $props->categories(),
        ]);
    }

    public function calendar(Request $request, Household $household, TaskCalendarQuery $calendar): Response
    {
        $user = $this->user($request);
        $props = $this->props();
        $filters = $props->calendarFilters($request);
        $view = $props->stringOrDefault($request->query('view'), 'month');
        if (! in_array($view, ['month', 'week', 'day', 'agenda'], true)) {
            $view = 'month';
        }
        $anchor = $props->dateOrToday($request->query('date'));

        $data = match ($view) {
            'week' => $calendar->week($household, $anchor, $filters, $user),
            'day' => $calendar->day($household, $anchor, $filters, $user),
            'agenda' => $calendar->agenda($household, $anchor, max(1, min(90, (int) $request->query('days', 30))), $filters, $user),
            default => $calendar->month($household, $anchor->year, $anchor->month, $filters, $user),
        };

        return Inertia::render('tasks/Calendar', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [['title' => 'Calendario']])),
            'calendar' => $data,
            'view' => $view,
            'date' => $anchor->toDateString(),
            'filters' => $filters,
            'members' => $props->members($household, $request),
            'categories' => $props->categories(),
        ]);
    }

    public function create(Request $request, Household $household): Response
    {
        $user = $this->user($request);
        $props = $this->props();

        return Inertia::render('tasks/Tasks/Create', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [['title' => 'Nueva tarea']])),
            'task' => null,
            'prefill' => $props->prefill($request),
            'options' => $props->formOptions($household, $user, $request, true),
        ]);
    }

    public function store(StoreTaskRequest $request, Household $household, CreateTask $action): RedirectResponse
    {
        $task = $action->execute($household, TaskData::fromArray($request->validated()), $this->user($request));
        $this->flashToast(__('tasks.toasts.task_created'));

        return to_route('households.tasks.show', [$household, $task]);
    }

    public function show(Request $request, Household $household, Task $task): Response
    {
        $this->assertTaskBelongsToHousehold($household, $task);

        return Inertia::render('tasks/Tasks/Show', $this->taskDetailProps(
            $request,
            $household,
            $task,
            'tasks/Tasks/Show',
            $task->title,
        ) + [
            'next_dates' => array_map(
                static fn (Carbon $date): string => $date->toDateString(),
                app(TaskRecurrenceCalculator::class)->previewForTask($task, 4),
            ),
        ]);
    }

    public function edit(Request $request, Household $household, Task $task): Response
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $user = $this->user($request);
        $props = $this->props();
        $task = $this->loadTaskDetail($task);

        return Inertia::render('tasks/Tasks/Edit', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [
                ['title' => $task->title, 'href' => route('households.tasks.show', [$household, $task])],
                ['title' => 'Editar'],
            ])),
            'task' => (new TaskResource($task))->resolve($request),
            'prefill' => [],
            'options' => $props->formOptions($household, $user, $request, true),
        ]);
    }

    public function update(UpdateTaskRequest $request, Household $household, Task $task, UpdateTask $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $updated = $action->execute($task, TaskData::fromArray($request->validated()), $this->user($request));
        $this->flashToast(__('tasks.toasts.task_updated'));

        return to_route('households.tasks.show', [$household, $updated]);
    }

    public function destroy(TaskActionRequest $request, Household $household, Task $task, CancelTask $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $action->execute($task, $this->user($request));
        $this->flashToast(__('tasks.toasts.task_cancelled'));

        return to_route('households.tasks.index', $household);
    }

    public function complete(CompleteTaskRequest $request, Household $household, Task $task, CompleteTask $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $validated = $request->validated();
        $action->execute(
            $task,
            $this->user($request),
            isset($validated['occurrence_id']) ? (string) $validated['occurrence_id'] : null,
            isset($validated['completed_at']) ? Carbon::parse((string) $validated['completed_at']) : null,
            isset($validated['notes']) ? (string) $validated['notes'] : null,
        );
        $this->flashToast(__('tasks.toasts.task_completed'));

        return to_route('households.tasks.show', [$household, $task]);
    }

    public function start(TaskOccurrenceActionRequest $request, Household $household, Task $task, StartTask $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $action->execute($task, $this->user($request), $this->nullableString($request->validated('occurrence_id')));
        $this->flashToast(__('tasks.toasts.task_started'));

        return to_route('households.tasks.executions.show', [$household, $task, 'occurrence_id' => $occurrence->id]);
    }

    public function pause(TaskOccurrenceActionRequest $request, Household $household, Task $task, PauseTask $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $action->execute($task, $this->user($request), $this->nullableString($request->validated('occurrence_id')));
        $this->flashToast(__('tasks.toasts.task_paused'));

        return to_route('households.tasks.executions.show', [$household, $task]);
    }

    public function resume(TaskOccurrenceActionRequest $request, Household $household, Task $task, ResumeTask $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $action->execute($task, $this->user($request), $this->nullableString($request->validated('occurrence_id')));
        $this->flashToast(__('tasks.toasts.task_resumed'));

        return to_route('households.tasks.executions.show', [$household, $task]);
    }

    public function archive(TaskActionRequest $request, Household $household, Task $task, ArchiveTask $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $action->execute($task, $this->user($request));
        $this->flashToast(__('tasks.toasts.task_archived'));

        return to_route('households.tasks.index', $household);
    }

    public function duplicate(TaskActionRequest $request, Household $household, Task $task, DuplicateTask $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $copy = $action->execute($task, $this->user($request));
        $this->flashToast(__('tasks.toasts.task_duplicated'));

        return to_route('households.tasks.show', [$household, $copy]);
    }

    public function reschedule(RescheduleTaskRequest $request, Household $household, Task $task, RescheduleTask $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $action->execute($task, TaskRescheduleData::fromArray($request->validated()), $this->user($request));
        $this->flashToast(__('tasks.toasts.task_rescheduled'));

        return to_route('households.tasks.show', [$household, $task]);
    }

    public function reassign(ReassignTaskRequest $request, Household $household, Task $task, ReassignTask $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $validated = $request->validated();
        $action->execute($task, (string) $validated['assigned_member_id'], $this->user($request));
        $this->flashToast(__('tasks.toasts.task_reassigned'));

        return to_route('households.tasks.show', [$household, $task]);
    }

    public function updateRotation(UpdateTaskRotationRequest $request, Household $household, Task $task, UpdateTaskRotation $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $validated = $request->validated();
        $action->execute(
            $task,
            array_values(array_map('strval', (array) $validated['member_ids'])),
            isset($validated['next_member_id']) ? (string) $validated['next_member_id'] : null,
            $this->user($request),
        );
        $this->flashToast(__('tasks.toasts.rotation_updated'));

        return to_route('households.tasks.show', [$household, $task]);
    }

    public function document(Request $request, Household $household, Task $task, TaskDocument $document): BinaryFileResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        abort_unless($document->task_id === $task->id, 404);
        abort_unless($document->path !== null && $document->linked_document_id === null, 404);
        $disk = Storage::disk($document->disk !== '' ? $document->disk : 'local');
        abort_unless($disk->exists((string) $document->path), 404);

        return response()->file($disk->path((string) $document->path), [
            'Content-Type' => $document->mime ?? 'application/octet-stream',
        ]);
    }

    private function nullableString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
