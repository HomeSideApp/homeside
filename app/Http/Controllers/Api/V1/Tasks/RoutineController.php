<?php

namespace App\Http\Controllers\Api\V1\Tasks;

use App\Actions\Tasks\ArchiveRoutine;
use App\Actions\Tasks\CompleteRoutineStep;
use App\Actions\Tasks\DuplicateRoutine;
use App\Actions\Tasks\FinishRoutine;
use App\Actions\Tasks\PauseRoutine;
use App\Actions\Tasks\ResumeRoutine;
use App\Actions\Tasks\StartRoutine;
use App\Enums\Tasks\TaskRoutineMode;
use App\Enums\Tasks\TaskState;
use App\Http\Controllers\Api\V1\Tasks\Concerns\InteractsWithTasksApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\CompleteRoutineStepRequest;
use App\Http\Requests\Tasks\TaskActionRequest;
use App\Http\Requests\Tasks\TaskOccurrenceActionRequest;
use App\Http\Resources\Tasks\TaskOccurrenceResource;
use App\Http\Resources\Tasks\TaskOccurrenceStepResource;
use App\Http\Resources\Tasks\TaskResource;
use App\Models\Household;
use App\Models\Task;
use App\Services\Tasks\TaskExecutionProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * API v1 parity for routines listing, execution and step completion.
 */
final class RoutineController extends Controller
{
    use InteractsWithTasksApi;

    public function index(Request $request, Household $household): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', Rule::enum(TaskState::class)],
            'routine_mode' => ['nullable', Rule::enum(TaskRoutineMode::class)],
            'assigned_member_id' => ['nullable', 'uuid'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Task::query()
            ->where('household_id', $household->id)
            ->where('kind', 'routine')
            ->with([
                'assignedMember.user',
                'inventoryItem',
                'location',
                'professionalContact',
                'rotation.members.member.user',
                'checklistSteps.assignedMember.user',
                'occurrences.occurrenceSteps',
            ]);
        if (isset($filters['search']) && trim((string) $filters['search']) !== '') {
            $query->where('title', 'like', '%'.trim((string) $filters['search']).'%');
        }
        foreach (['state', 'routine_mode', 'assigned_member_id'] as $key) {
            if (isset($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }

        $paginator = $query->orderBy('title')->paginate((int) ($filters['per_page'] ?? 15))->withQueryString();
        $progress = app(TaskExecutionProgress::class);
        foreach ($paginator->items() as $task) {
            $task->setAttribute('execution_progress', $progress->forTask($task));
        }

        return TaskResource::collection($paginator);
    }

    public function show(Request $request, Household $household, Task $task): TaskResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        abort_unless($task->kind->value === 'routine', 404, 'Resource not found.');
        $task = $this->loadTaskDetail($task, $this->nullableString($request->query('occurrence_id')));
        $task->setAttribute('execution_progress', app(TaskExecutionProgress::class)->forTask($task, $task->getRelation('activeOccurrence')));

        return new TaskResource($task);
    }

    public function start(TaskOccurrenceActionRequest $request, Household $household, Task $task, StartRoutine $action): TaskOccurrenceResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $action->execute($task, $this->user($request));

        $occurrence->wasRecentlyCreated = false;

        return new TaskOccurrenceResource($occurrence->load(['task', 'assignedMember.user']));
    }

    public function pause(TaskOccurrenceActionRequest $request, Household $household, Task $task, PauseRoutine $action): TaskOccurrenceResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $action->execute($task, $this->user($request), $this->nullableString($request->validated('occurrence_id')));

        $occurrence->wasRecentlyCreated = false;

        return new TaskOccurrenceResource($occurrence->load(['task', 'assignedMember.user']));
    }

    public function resume(TaskOccurrenceActionRequest $request, Household $household, Task $task, ResumeRoutine $action): TaskOccurrenceResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $action->execute($task, $this->user($request), $this->nullableString($request->validated('occurrence_id')));

        $occurrence->wasRecentlyCreated = false;

        return new TaskOccurrenceResource($occurrence->load(['task', 'assignedMember.user']));
    }

    public function finish(TaskOccurrenceActionRequest $request, Household $household, Task $task, FinishRoutine $action): TaskOccurrenceResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $validated = $request->validated();
        $occurrence = $action->execute(
            $task,
            $this->user($request),
            $this->nullableString($validated['occurrence_id'] ?? null),
            isset($validated['completed_at']) ? Carbon::parse((string) $validated['completed_at']) : null,
        );

        $occurrence->wasRecentlyCreated = false;

        return new TaskOccurrenceResource($occurrence->load(['task', 'assignedMember.user', 'completedByMember.user']));
    }

    public function archive(TaskActionRequest $request, Household $household, Task $task, ArchiveRoutine $action): TaskResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $archived = $action->execute($task, $this->user($request));

        return new TaskResource($this->loadTaskSummary($archived));
    }

    public function duplicate(TaskActionRequest $request, Household $household, Task $task, DuplicateRoutine $action): JsonResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $copy = $action->execute($task, $this->user($request));

        return (new TaskResource($this->loadTaskDetail($copy)))->response()->setStatusCode(201);
    }

    public function completeStep(
        CompleteRoutineStepRequest $request,
        Household $household,
        Task $task,
        string $step,
        CompleteRoutineStep $action,
    ): TaskOccurrenceStepResource {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrenceStep = $action->execute($task, $step, $this->user($request), $this->nullableString($request->validated('occurrence_id')));

        $occurrenceStep->wasRecentlyCreated = false;

        return new TaskOccurrenceStepResource($occurrenceStep->load(['checklistStep', 'completedByMember.user']));
    }
}
