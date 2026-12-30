<?php

namespace App\Http\Controllers\Web\Tasks;

use App\Actions\Tasks\ArchiveRoutine;
use App\Actions\Tasks\CompleteRoutineStep;
use App\Actions\Tasks\DuplicateRoutine;
use App\Actions\Tasks\FinishRoutine;
use App\Actions\Tasks\PauseRoutine;
use App\Actions\Tasks\ResumeRoutine;
use App\Actions\Tasks\StartRoutine;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Tasks\Concerns\InteractsWithTasksWeb;
use App\Http\Requests\Tasks\CompleteRoutineStepRequest;
use App\Http\Requests\Tasks\TaskActionRequest;
use App\Http\Requests\Tasks\TaskOccurrenceActionRequest;
use App\Http\Resources\Tasks\TaskResource;
use App\Models\Household;
use App\Models\Task;
use App\Services\Tasks\TaskCommentQuery;
use App\Services\Tasks\TaskExecutionProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Handles routine listing and routine execution actions.
 */
final class RoutineController extends Controller
{
    use InteractsWithTasksWeb;

    public function index(Request $request, Household $household): Response
    {
        $user = $this->user($request);
        $props = $this->props();
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'state' => $props->stringOrNull($request->query('state')),
            'routine_mode' => $props->stringOrNull($request->query('routine_mode')),
        ];

        $query = Task::query()
            ->where('household_id', $household->id)
            ->where('kind', 'routine')
            ->with([
                'assignedMember.user',
                'checklistSteps.assignedMember.user',
                'rotation.members.member.user',
                'occurrences.occurrenceSteps',
            ]);
        if ($filters['search'] !== '') {
            $term = '%'.$filters['search'].'%';
            $query->where('title', 'like', $term);
        }
        if ($filters['state'] !== null) {
            $query->where('state', $filters['state']);
        }
        if ($filters['routine_mode'] !== null) {
            $query->where('routine_mode', $filters['routine_mode']);
        }

        $progress = app(TaskExecutionProgress::class);
        $routines = $query->orderBy('title')->get()->map(function (Task $task) use ($request, $progress): array {
            $row = (new TaskResource($task))->resolve($request);
            $row['progress'] = $progress->forTask($task);

            return $row;
        })->values()->all();

        return Inertia::render('tasks/Routines/Index', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [['title' => 'Rutinas']])),
            'routines' => $routines,
            'filters' => $filters,
            'members' => $props->members($household, $request),
        ]);
    }

    public function show(Request $request, Household $household, Task $task): Response
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        abort_unless($task->kind->value === 'routine', 404);
        $user = $this->user($request);
        $props = $this->props();
        $task = $this->loadTaskDetail($task);
        $progress = app(TaskExecutionProgress::class)->forTask($task, $task->getRelation('activeOccurrence'));
        $task->setAttribute('execution_progress', $progress);

        return Inertia::render('tasks/Routines/Show', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [
                ['title' => 'Rutinas', 'href' => route('households.tasks.routines.index', $household)],
                ['title' => $task->title],
            ])),
            'routine' => (new TaskResource($task))->resolve($request),
            'progress' => $progress,
            'comments' => app(TaskCommentQuery::class)->forTask($task),
            'members' => $props->members($household, $request),
            'options' => $props->formOptions($household, $user, $request),
        ]);
    }

    public function start(TaskOccurrenceActionRequest $request, Household $household, Task $task, StartRoutine $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $action->execute($task, $this->user($request));
        $this->flashToast(__('tasks.toasts.routine_started'));

        return to_route('households.tasks.routines.show', [$household, $task]);
    }

    public function pause(TaskOccurrenceActionRequest $request, Household $household, Task $task, PauseRoutine $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $action->execute($task, $this->user($request), $this->nullableString($request->validated('occurrence_id')));
        $this->flashToast(__('tasks.toasts.routine_paused'));

        return to_route('households.tasks.routines.show', [$household, $task]);
    }

    public function resume(TaskOccurrenceActionRequest $request, Household $household, Task $task, ResumeRoutine $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $action->execute($task, $this->user($request), $this->nullableString($request->validated('occurrence_id')));
        $this->flashToast(__('tasks.toasts.routine_resumed'));

        return to_route('households.tasks.routines.show', [$household, $task]);
    }

    public function finish(TaskOccurrenceActionRequest $request, Household $household, Task $task, FinishRoutine $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $validated = $request->validated();
        $action->execute(
            $task,
            $this->user($request),
            $this->nullableString($validated['occurrence_id'] ?? null),
            isset($validated['completed_at']) ? Carbon::parse((string) $validated['completed_at']) : null,
        );
        $this->flashToast(__('tasks.toasts.routine_finished'));

        return to_route('households.tasks.routines.show', [$household, $task]);
    }

    public function archive(TaskActionRequest $request, Household $household, Task $task, ArchiveRoutine $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $action->execute($task, $this->user($request));
        $this->flashToast(__('tasks.toasts.routine_archived'));

        return to_route('households.tasks.routines.index', $household);
    }

    public function duplicate(TaskActionRequest $request, Household $household, Task $task, DuplicateRoutine $action): RedirectResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $copy = $action->execute($task, $this->user($request));
        $this->flashToast(__('tasks.toasts.routine_duplicated'));

        return to_route('households.tasks.routines.show', [$household, $copy]);
    }

    public function completeStep(
        CompleteRoutineStepRequest $request,
        Household $household,
        Task $task,
        string $step,
        CompleteRoutineStep $action,
    ): RedirectResponse {
        $this->assertTaskBelongsToHousehold($household, $task);
        $stepResult = $action->execute($task, $step, $this->user($request), $this->nullableString($request->validated('occurrence_id')));
        $this->flashToast(__('tasks.toasts.step_completed'));

        return to_route('households.tasks.routines.show', [$household, $task, 'occurrence_id' => $stepResult->occurrence_id]);
    }

    private function nullableString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
