<?php

namespace App\Http\Resources\Tasks;

use App\Http\Resources\Tasks\Concerns\BuildsTaskUrls;
use App\Models\InventoryLocation;
use App\Models\Task;
use App\Services\Tasks\TaskMaterialAvailability;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Task */
final class TaskResource extends JsonResource
{
    use BuildsTaskUrls;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $task = $this->resource;
        $assigned = $task->relationLoaded('assignedMember') ? $task->assignedMember : null;
        $inventoryItem = $task->relationLoaded('inventoryItem') ? $task->inventoryItem : null;
        $location = $task->relationLoaded('location') ? $task->location : null;
        $contact = $task->relationLoaded('professionalContact') ? $task->professionalContact : null;
        $incident = $task->relationLoaded('incident') ? $task->incident : null;
        $transaction = $task->relationLoaded('economicTransaction') ? $task->economicTransaction : null;
        $progress = $task->getAttribute('execution_progress');

        return [
            'id' => $task->id,
            'household_id' => $task->household_id,
            'kind' => $task->kind->value,
            'routine_mode' => $task->routine_mode?->value,
            'title' => $task->title,
            'description' => $task->description,
            'category' => $task->category?->value,
            'priority' => $task->priority->value,
            'state' => $task->state->value,
            'due_date' => $task->due_date?->toDateString(),
            'due_time' => $task->due_time,
            'assigned_member_id' => $task->assigned_member_id,
            'assigned_member_name' => $assigned?->user?->name,
            'assigned_member' => $assigned === null ? null : [
                'id' => $assigned->id,
                'user_id' => $assigned->user_id,
                'name' => $assigned->user?->name,
            ],
            'estimated_minutes' => $task->estimated_minutes,
            'execution_mode' => $task->execution_mode->value,
            'recurrence_mode' => $task->recurrence_mode?->value,
            'recurrence_frequency' => $task->recurrence_frequency?->value,
            'recurrence_interval' => $task->recurrence_interval,
            'recurrence_starts_at' => $task->recurrence_starts_at?->toDateString(),
            'recurrence_weekdays' => $task->recurrence_weekdays ?? [],
            'recurrence_ends_at' => $task->recurrence_ends_at?->toDateString(),
            'recurrence_next_at' => $task->recurrence_next_at?->toISOString(),
            'recurrence' => [
                'mode' => $task->recurrence_mode?->value,
                'frequency' => $task->recurrence_frequency?->value,
                'interval' => $task->recurrence_interval,
                'starts_at' => $task->recurrence_starts_at?->toDateString(),
                'weekdays' => $task->recurrence_weekdays ?? [],
                'ends_at' => $task->recurrence_ends_at?->toDateString(),
            ],
            'inventory_item_id' => $task->inventory_item_id,
            'inventory_item' => $inventoryItem === null ? null : [
                'id' => $inventoryItem->id,
                'name' => $inventoryItem->name,
                'code' => $inventoryItem->code,
                'serial_number' => $inventoryItem->serial_number,
                'unit' => $inventoryItem->unit->value,
                'stock' => $inventoryItem->totalStock(),
            ],
            'location_id' => $task->location_id,
            'location' => $location === null ? null : [
                'id' => $location->id,
                'name' => $location->name,
                'type' => $location->type->value,
                'breadcrumb_names' => $this->locationBreadcrumbNames($location->path, $location->id, $location->name),
            ],
            'maintenance_type' => $task->maintenance_type?->value,
            'expected_measurement_label' => $task->expected_measurement_label,
            'expected_measurement_value' => $task->expected_measurement_value,
            'expected_measurement_unit' => $task->expected_measurement_unit,
            'measurement_mandatory' => (bool) $task->measurement_mandatory,
            'incident_id' => $task->incident_id,
            'incident' => $incident === null ? null : [
                'id' => $incident->id,
                'number' => $incident->number,
                'title' => $incident->title,
                'status' => $incident->status->value,
                'severity' => $incident->severity->value,
                'operational_status' => $incident->operational_status->value,
            ],
            'professional_contact_id' => $task->professional_contact_id,
            'professional_contact' => $contact === null ? null : [
                'id' => $contact->id,
                'name' => $contact->display_name,
                'type' => $contact->type,
            ],
            'appointment_at' => $task->appointment_at?->toISOString(),
            'budget_minor' => $task->budget_minor,
            'material_cost_minor' => $task->material_cost_minor,
            'currency' => $task->currency,
            'economic_transaction_id' => $task->economic_transaction_id,
            'economic_transaction' => $transaction === null ? null : [
                'id' => $transaction->id,
                'title' => $transaction->title,
                'amount_minor' => $transaction->amount_minor,
                'currency' => $transaction->currency,
            ],
            'template_id' => $task->template_id,
            'paused_at' => $task->paused_at?->toISOString(),
            'archived_at' => $task->archived_at?->toISOString(),
            'completed_at' => $task->completed_at?->toISOString(),
            'created_by_member_id' => $task->created_by_member_id,
            'checklist_steps' => $task->relationLoaded('checklistSteps')
                ? $task->checklistSteps->map(static fn ($step): array => [
                    'id' => $step->id,
                    'title' => $step->title,
                    'instructions' => $step->instructions,
                    'assigned_member_id' => $step->assigned_member_id,
                    'estimated_minutes' => $step->estimated_minutes,
                    'is_required' => (bool) $step->is_required,
                    'position' => $step->position,
                    'completed_at' => $step->completed_at?->toISOString(),
                    'completed_by_member_id' => $step->completed_by_member_id,
                ])->values()->all()
                : null,
            'materials' => $task->relationLoaded('materials')
                ? $task->materials->map(function ($material): array {
                    $item = $material->relationLoaded('inventoryItem') ? $material->inventoryItem : null;
                    $badge = app(TaskMaterialAvailability::class)->badge($item, (float) $material->quantity);

                    return [
                        'id' => $material->id,
                        'inventory_item_id' => $material->inventory_item_id,
                        'name' => $material->name,
                        'quantity' => (float) $material->quantity,
                        'unit' => $material->unit,
                        'cost_minor' => $material->cost_minor,
                        'currency' => $material->currency,
                        'position' => $material->position,
                        'available' => $badge['available'],
                        'stock' => $badge['stock'],
                        'stock_status' => $badge['status'],
                    ];
                })->values()->all()
                : null,
            'rotation' => $task->relationLoaded('rotation') && $task->rotation !== null
                ? [
                    'id' => $task->rotation->id,
                    'next_member_id' => $task->rotation->next_member_id,
                    'member_ids' => $task->rotation->members->pluck('household_member_id')->values()->all(),
                    'members' => $task->rotation->members->map(static fn ($member): array => [
                        'id' => $member->id,
                        'household_member_id' => $member->household_member_id,
                        'member_name' => $member->member?->user?->name,
                        'position' => $member->position,
                    ])->values()->all(),
                ]
                : null,
            'documents' => $task->relationLoaded('documents')
                ? TaskDocumentResource::collection($task->documents)->resolve($request)
                : null,
            'reminder_rules' => $task->relationLoaded('reminderRules')
                ? $task->reminderRules->map(static fn ($rule): array => [
                    'id' => $rule->id,
                    'offset_minutes' => $rule->offset_minutes,
                    'remind_at' => $rule->remind_at?->toISOString(),
                    'is_active' => (bool) $rule->is_active,
                    'recipient_member_ids' => $rule->relationLoaded('recipients')
                        ? $rule->recipients->pluck('household_member_id')->values()->all()
                        : [],
                ])->values()->all()
                : null,
            'occurrences' => $task->relationLoaded('occurrences')
                ? TaskOccurrenceResource::collection($task->occurrences)->resolve($request)
                : null,
            'comments' => $task->relationLoaded('comments')
                ? TaskCommentResource::collection($task->comments)->resolve($request)
                : null,
            'incidents' => $task->relationLoaded('incidents')
                ? $task->incidents->map(static fn ($linked): array => [
                    'id' => $linked->id,
                    'number' => $linked->number,
                    'title' => $linked->title,
                    'status' => $linked->status->value,
                    'severity' => $linked->severity->value,
                    'operational_status' => $linked->operational_status->value,
                ])->values()->all()
                : null,
            'progress' => is_array($progress) ? $progress : null,
            'links' => [
                'self' => $this->taskUrl($request, 'households.tasks.show', [
                    'household' => $task->household_id,
                    'task' => $task->id,
                ], 'households/'.$task->household_id.'/tasks/'.$task->id),
                'edit' => $this->taskUrl($request, 'households.tasks.edit', [
                    'household' => $task->household_id,
                    'task' => $task->id,
                ], 'households/'.$task->household_id.'/tasks/'.$task->id.'/edit'),
                'execution' => $this->taskUrl($request, 'households.tasks.executions.show', [
                    'household' => $task->household_id,
                    'task' => $task->id,
                ], 'households/'.$task->household_id.'/tasks/executions/'.$task->id),
                'finalize' => $this->taskUrl($request, 'households.tasks.executions.finalize.show', [
                    'household' => $task->household_id,
                    'task' => $task->id,
                ], 'households/'.$task->household_id.'/tasks/executions/'.$task->id.'/finalize'),
                'routines' => $task->kind->value === 'routine'
                    ? $this->taskUrl($request, 'households.tasks.routines.show', [
                        'household' => $task->household_id,
                        'task' => $task->id,
                    ], 'households/'.$task->household_id.'/tasks/routines/'.$task->id)
                    : null,
            ],
            'created_at' => $task->created_at?->toISOString(),
            'updated_at' => $task->updated_at?->toISOString(),
        ];
    }

    /**
     * @return list<string>
     */
    private function locationBreadcrumbNames(?string $path, string $id, string $fallback): array
    {
        if (! is_string($path) || $path === '') {
            return [$fallback];
        }
        $ids = array_values(array_filter(explode('/', $path)));
        if ($ids === []) {
            return [$fallback];
        }
        $names = InventoryLocation::query()->whereIn('id', $ids)->pluck('name', 'id');
        $rows = [];
        foreach ($ids as $locationId) {
            if (isset($names[$locationId])) {
                $rows[] = (string) $names[$locationId];
            }
        }

        return $rows === [] ? [$fallback] : $rows;
    }
}
