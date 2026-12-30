<?php

namespace App\Http\Controllers\Api\V1\Tasks;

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
use App\Enums\Tasks\TaskCategory;
use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskPriority;
use App\Enums\Tasks\TaskState;
use App\Http\Controllers\Api\V1\Tasks\Concerns\InteractsWithTasksApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\CompleteTaskRequest;
use App\Http\Requests\Tasks\ReassignTaskRequest;
use App\Http\Requests\Tasks\RescheduleTaskRequest;
use App\Http\Requests\Tasks\StoreTaskRequest;
use App\Http\Requests\Tasks\TaskActionRequest;
use App\Http\Requests\Tasks\TaskOccurrenceActionRequest;
use App\Http\Requests\Tasks\UpdateTaskRequest;
use App\Http\Requests\Tasks\UpdateTaskRotationRequest;
use App\Http\Resources\Tasks\TaskOccurrenceResource;
use App\Http\Resources\Tasks\TaskResource;
use App\Models\Household;
use App\Models\Task;
use App\Models\TaskDocument;
use App\Services\Tasks\TaskCalendarQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * API v1 parity for tasks hub lists, calendar, unified CRUD and lifecycle actions.
 */
final class TaskController extends Controller
{
    use InteractsWithTasksApi;

    public function index(Request $request, Household $household): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'kind' => ['nullable', Rule::enum(TaskKind::class)],
            'state' => ['nullable', Rule::enum(TaskState::class)],
            'category' => ['nullable', Rule::enum(TaskCategory::class)],
            'priority' => ['nullable', Rule::enum(TaskPriority::class)],
            'assigned_member_id' => ['nullable', 'uuid'],
            'inventory_item_id' => ['nullable', 'uuid'],
            'location_id' => ['nullable', 'uuid'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Task::query()
            ->where('household_id', $household->id)
            ->with([
                'assignedMember.user',
                'inventoryItem',
                'location',
                'professionalContact',
                'economicTransaction',
                'incident',
                'rotation.members.member.user',
            ]);
        if (isset($filters['search']) && trim((string) $filters['search']) !== '') {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($nested) use ($term): void {
                $nested->where('title', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhereHas('inventoryItem', fn ($item) => $item->where('name', 'like', $term));
            });
        }
        foreach (['kind', 'state', 'category', 'priority', 'assigned_member_id', 'inventory_item_id', 'location_id'] as $key) {
            if (isset($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }

        return TaskResource::collection(
            $query->orderByDesc('created_at')->orderByDesc('id')
                ->paginate((int) ($filters['per_page'] ?? 15))
                ->withQueryString(),
        );
    }

    public function calendar(Request $request, Household $household, TaskCalendarQuery $calendar): JsonResponse
    {
        $filters = $request->validate([
            'view' => ['nullable', Rule::in(['month', 'week', 'day', 'agenda'])],
            'date' => ['nullable', 'date'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'days' => ['nullable', 'integer', 'min:1', 'max:90'],
            'type' => ['nullable', Rule::in(['all', 'task', 'routine', 'maintenance', 'appointment'])],
            'category' => ['nullable', Rule::enum(TaskCategory::class)],
            'assigned_member_id' => ['nullable', 'uuid'],
        ]);
        $user = $this->user($request);
        $view = $filters['view'] ?? 'month';
        $anchor = isset($filters['date']) ? Carbon::parse((string) $filters['date'])->startOfDay() : Carbon::today();
        $queryFilters = [
            'type' => $filters['type'] ?? 'all',
            'category' => $filters['category'] ?? null,
            'assigned_member_id' => $filters['assigned_member_id'] ?? null,
        ];

        if ($view === 'month' && isset($filters['year'], $filters['month'])) {
            $data = $calendar->month($household, (int) $filters['year'], (int) $filters['month'], $queryFilters, $user);
        } elseif ($view === 'week') {
            $data = $calendar->week($household, $anchor, $queryFilters, $user);
        } elseif ($view === 'day') {
            $data = $calendar->day($household, $anchor, $queryFilters, $user);
        } elseif ($view === 'agenda') {
            $data = $calendar->agenda($household, $anchor, (int) ($filters['days'] ?? 30), $queryFilters, $user);
        } else {
            $data = $calendar->month($household, $anchor->year, $anchor->month, $queryFilters, $user);
        }

        return response()->json([
            'data' => $data['items'],
            'meta' => [
                'start' => $data['start'],
                'end' => $data['end'],
                'days' => $data['days'],
            ],
        ]);
    }

    public function store(StoreTaskRequest $request, Household $household, CreateTask $action): JsonResponse
    {
        $task = $action->execute($household, TaskData::fromArray($request->validated()), $this->user($request));

        return (new TaskResource($this->loadTaskDetail($task)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Household $household, Task $task): TaskResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);

        return new TaskResource($this->loadTaskDetail($task, $this->nullableString($request->query('occurrence_id'))));
    }

    public function update(UpdateTaskRequest $request, Household $household, Task $task, UpdateTask $action): TaskResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $updated = $action->execute($task, TaskData::fromArray($request->validated()), $this->user($request));

        return new TaskResource($this->loadTaskDetail($updated));
    }

    public function destroy(TaskActionRequest $request, Household $household, Task $task, CancelTask $action): TaskResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $cancelled = $action->execute($task, $this->user($request));

        return new TaskResource($this->loadTaskDetail($cancelled));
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

    public function start(TaskOccurrenceActionRequest $request, Household $household, Task $task, StartTask $action): TaskOccurrenceResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $action->execute($task, $this->user($request), $this->nullableString($request->validated('occurrence_id')));

        $occurrence->wasRecentlyCreated = false;

        return new TaskOccurrenceResource($occurrence->load(['task', 'assignedMember.user', 'completedByMember.user']));
    }

    public function pause(TaskOccurrenceActionRequest $request, Household $household, Task $task, PauseTask $action): TaskOccurrenceResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $action->execute($task, $this->user($request), $this->nullableString($request->validated('occurrence_id')));

        $occurrence->wasRecentlyCreated = false;

        return new TaskOccurrenceResource($occurrence->load(['task', 'assignedMember.user', 'completedByMember.user']));
    }

    public function resume(TaskOccurrenceActionRequest $request, Household $household, Task $task, ResumeTask $action): TaskOccurrenceResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $action->execute($task, $this->user($request), $this->nullableString($request->validated('occurrence_id')));

        $occurrence->wasRecentlyCreated = false;

        return new TaskOccurrenceResource($occurrence->load(['task', 'assignedMember.user', 'completedByMember.user']));
    }

    public function archive(TaskActionRequest $request, Household $household, Task $task, ArchiveTask $action): TaskResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $archived = $action->execute($task, $this->user($request));

        return new TaskResource($this->loadTaskDetail($archived));
    }

    public function duplicate(TaskActionRequest $request, Household $household, Task $task, DuplicateTask $action): JsonResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $copy = $action->execute($task, $this->user($request));

        return (new TaskResource($this->loadTaskDetail($copy)))->response()->setStatusCode(201);
    }

    public function reschedule(RescheduleTaskRequest $request, Household $household, Task $task, RescheduleTask $action): TaskOccurrenceResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $occurrence = $action->execute($task, TaskRescheduleData::fromArray($request->validated()), $this->user($request));

        $occurrence->wasRecentlyCreated = false;

        return new TaskOccurrenceResource($occurrence->load(['task', 'assignedMember.user']));
    }

    public function reassign(ReassignTaskRequest $request, Household $household, Task $task, ReassignTask $action): TaskResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $validated = $request->validated();
        $updated = $action->execute($task, (string) $validated['assigned_member_id'], $this->user($request));

        return new TaskResource($this->loadTaskDetail($updated));
    }

    public function document(Request $request, Household $household, Task $task, TaskDocument $document): BinaryFileResponse
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        abort_unless($document->task_id === $task->id, 404, 'Resource not found.');
        abort_unless($document->path !== null && $document->linked_document_id === null, 404, 'Resource not found.');
        $disk = Storage::disk($document->disk !== '' ? $document->disk : 'local');
        abort_unless($disk->exists((string) $document->path), 404, 'Resource not found.');

        return response()->file($disk->path((string) $document->path), [
            'Content-Type' => $document->mime ?? 'application/octet-stream',
        ]);
    }

    public function updateRotation(UpdateTaskRotationRequest $request, Household $household, Task $task, UpdateTaskRotation $action): TaskResource
    {
        $this->assertTaskBelongsToHousehold($household, $task);
        $validated = $request->validated();
        $updated = $action->execute(
            $task,
            array_values(array_map('strval', (array) $validated['member_ids'])),
            isset($validated['next_member_id']) ? (string) $validated['next_member_id'] : null,
            $this->user($request),
        );

        return new TaskResource($this->loadTaskDetail($updated));
    }
}
