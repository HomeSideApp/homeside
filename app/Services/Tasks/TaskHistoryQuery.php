<?php

namespace App\Services\Tasks;

use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Models\Household;
use App\Models\TaskOccurrence;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Filters completed task/maintenance executions for the history list and
 * builds the historical execution detail payload.
 */
final class TaskHistoryQuery
{
    public function __construct(private readonly TasksGuard $guard) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, TaskOccurrence>
     */
    public function execute(
        Household|string $household,
        array $filters = [],
        ?User $actor = null,
        int $perPage = 20,
    ): LengthAwarePaginator {
        $householdModel = $actor !== null
            ? $this->guard->assertRead($actor, $household)
            : $this->guard->resolveHousehold($household);

        $query = TaskOccurrence::query()
            ->where('household_id', $householdModel->id)
            ->where('status', TaskOccurrenceStatus::Completed->value)
            ->with([
                'task.inventoryItem',
                'task.location',
                'task.professionalContact',
                'assignedMember.user',
                'completedByMember.user',
                'paidByMember.user',
                'economicTransaction',
            ])
            ->orderByDesc('completed_at')
            ->orderByDesc('id');

        $search = isset($filters['search']) && is_string($filters['search']) ? trim($filters['search']) : '';
        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(function ($nested) use ($term): void {
                $nested->where('notes', 'like', $term)
                    ->orWhereHas('task', fn ($task) => $task
                        ->where('title', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhereHas('inventoryItem', fn ($item) => $item->where('name', 'like', $term)))
                    ->orWhereHas('completedByMember.user', fn ($user) => $user->where('name', 'like', $term));
            });
        }

        $series = $filters['series'] ?? null;
        if (is_string($series) && $series !== '') {
            $query->where(function ($nested) use ($series): void {
                $nested->where('task_id', $series)
                    ->orWhereHas('task', fn ($task) => $task->where('inventory_item_id', $series))
                    ->orWhereHas('task', fn ($task) => $task->where('legacy_source_id', $series));
            });
        }

        $result = $filters['result'] ?? null;
        if (is_string($result) && $result !== '') {
            $query->where('result', $result);
        }

        if (isset($filters['from']) && is_string($filters['from']) && $filters['from'] !== '') {
            $query->whereDate('completed_at', '>=', $filters['from']);
        }
        if (isset($filters['to']) && is_string($filters['to']) && $filters['to'] !== '') {
            $query->whereDate('completed_at', '<=', $filters['to']);
        }
        if (isset($filters['kind']) && is_string($filters['kind']) && $filters['kind'] !== '') {
            $query->whereHas('task', fn ($task) => $task->where('kind', $filters['kind']));
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /** @return array<string, mixed> */
    public function detail(TaskOccurrence $occurrence): array
    {
        $occurrence->load([
            'task.inventoryItem',
            'task.location',
            'task.professionalContact',
            'completedByMember.user',
            'paidByMember.user',
            'assignedMember.user',
            'economicTransaction',
            'materials.inventoryItem',
            'photos',
            'task.documents',
        ]);

        $task = $occurrence->task;
        $completedByMember = $occurrence->completedByMember;
        $completedByName = $completedByMember !== null ? $completedByMember->user?->name : null;
        if ($completedByName === null) {
            $professional = $task->professionalContact;
            $completedByName = $professional !== null ? $professional->display_name : null;
        }

        return [
            'id' => $occurrence->id,
            'occurrence_id' => $occurrence->id,
            'task_id' => $occurrence->task_id,
            'title' => $task->title,
            'description' => $task->description,
            'kind' => $task->kind->value,
            'category' => $task->category?->value,
            'status' => $occurrence->status->value,
            'due_date' => $occurrence->due_date->toDateString(),
            'due_time' => $occurrence->due_time,
            'completed_at' => $occurrence->completed_at?->toDateTimeString(),
            'completed_by_member_id' => $occurrence->completed_by_member_id,
            'completed_by_name' => $completedByName,
            'real_duration_minutes' => $occurrence->real_duration_minutes,
            'result' => $occurrence->result?->value,
            'final_equipment_status' => $occurrence->final_equipment_status,
            'measurements' => $occurrence->measurements,
            'notes' => $occurrence->notes,
            'real_cost_minor' => $occurrence->real_cost_minor,
            'currency' => $occurrence->currency,
            'paid_by_member_id' => $occurrence->paid_by_member_id,
            'economic_transaction_id' => $occurrence->economic_transaction_id,
            'inventory_item_id' => $task->inventory_item_id,
            'inventory_item_name' => $task->inventoryItem?->name,
            'location_id' => $task->location_id,
            'location_name' => $task->location?->name,
            'materials' => $occurrence->materials->map(fn ($material): array => [
                'id' => $material->id,
                'inventory_item_id' => $material->inventory_item_id,
                'name' => $material->name,
                'quantity' => (float) $material->quantity,
                'unit' => $material->unit,
                'cost_minor' => $material->cost_minor,
                'currency' => $material->currency,
                'stock_discounted_at' => $material->stock_discounted_at?->toDateTimeString(),
            ])->values()->all(),
            'photos' => $occurrence->photos->map(fn ($photo): array => [
                'id' => $photo->id,
                'path' => $photo->path,
                'original_filename' => $photo->original_filename,
            ])->values()->all(),
            'documents' => $task->documents
                ->where('occurrence_id', $occurrence->id)
                ->map(fn ($document): array => [
                    'id' => $document->id,
                    'kind' => $document->kind->value,
                    'title' => $document->title,
                    'path' => $document->path,
                    'linked_document_type' => $document->linked_document_type,
                    'linked_document_id' => $document->linked_document_id,
                ])->values()->all(),
        ];
    }
}
