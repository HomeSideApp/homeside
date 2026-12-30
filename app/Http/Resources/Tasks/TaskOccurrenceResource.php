<?php

namespace App\Http\Resources\Tasks;

use App\Http\Resources\Tasks\Concerns\BuildsTaskUrls;
use App\Models\TaskOccurrence;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TaskOccurrence */
final class TaskOccurrenceResource extends JsonResource
{
    use BuildsTaskUrls;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $occurrence = $this->resource;
        $task = $occurrence->relationLoaded('task') ? $occurrence->task : null;

        return [
            'id' => $occurrence->id,
            'occurrence_id' => $occurrence->id,
            'household_id' => $occurrence->household_id,
            'task_id' => $occurrence->task_id,
            'title' => $task?->title,
            'task' => $task === null ? null : [
                'id' => $task->id,
                'kind' => $task->kind->value,
                'title' => $task->title,
                'category' => $task->category?->value,
                'priority' => $task->priority->value,
                'state' => $task->state->value,
                'inventory_item_id' => $task->inventory_item_id,
                'location_id' => $task->location_id,
            ],
            'due_date' => $occurrence->due_date->toDateString(),
            'due_time' => $occurrence->due_time,
            'original_due_date' => $occurrence->original_due_date?->toDateString(),
            'original_due_time' => $occurrence->original_due_time,
            'status' => $occurrence->status->value,
            'reschedule_scope' => $occurrence->reschedule_scope?->value,
            'assigned_member_id' => $occurrence->assigned_member_id,
            'assigned_member_name' => $occurrence->assignedMember?->user?->name,
            'started_at' => $occurrence->started_at?->toISOString(),
            'paused_at' => $occurrence->paused_at?->toISOString(),
            'completed_at' => $occurrence->completed_at?->toISOString(),
            'completed_by_member_id' => $occurrence->completed_by_member_id,
            'completed_by_name' => $occurrence->completedByMember?->user?->name,
            'real_duration_minutes' => $occurrence->real_duration_minutes,
            'result' => $occurrence->result?->value,
            'final_equipment_status' => $occurrence->final_equipment_status,
            'measurements' => $occurrence->measurements,
            'notes' => $occurrence->notes,
            'real_cost_minor' => $occurrence->real_cost_minor,
            'currency' => $occurrence->currency,
            'paid_by_member_id' => $occurrence->paid_by_member_id,
            'paid_by_name' => $occurrence->paidByMember?->user?->name,
            'economic_transaction_id' => $occurrence->economic_transaction_id,
            'economic_transaction' => $occurrence->relationLoaded('economicTransaction') && $occurrence->economicTransaction !== null ? [
                'id' => $occurrence->economicTransaction->id,
                'title' => $occurrence->economicTransaction->title,
                'amount_minor' => $occurrence->economicTransaction->amount_minor,
                'currency' => $occurrence->economicTransaction->currency,
            ] : null,
            'occurrence_steps' => $occurrence->relationLoaded('occurrenceSteps')
                ? $occurrence->occurrenceSteps->map(static fn ($step): array => [
                    'id' => $step->id,
                    'checklist_step_id' => $step->checklist_step_id,
                    'completed_at' => $step->completed_at?->toISOString(),
                    'completed_by_member_id' => $step->completed_by_member_id,
                ])->values()->all()
                : null,
            'materials' => $occurrence->relationLoaded('materials')
                ? $occurrence->materials->map(static fn ($material): array => [
                    'id' => $material->id,
                    'task_material_id' => $material->task_material_id,
                    'inventory_item_id' => $material->inventory_item_id,
                    'name' => $material->name,
                    'quantity' => (float) $material->quantity,
                    'unit' => $material->unit,
                    'cost_minor' => $material->cost_minor,
                    'currency' => $material->currency,
                    'stock_discounted_at' => $material->stock_discounted_at?->toISOString(),
                ])->values()->all()
                : null,
            'photos' => $occurrence->relationLoaded('photos')
                ? $occurrence->photos->map(fn ($photo): array => [
                    'id' => $photo->id,
                    'path' => $photo->path,
                    'mime' => $photo->mime,
                    'size' => $photo->size,
                    'original_filename' => $photo->original_filename,
                    'sort_order' => $photo->sort_order,
                    'url' => $this->taskUrl($request, 'households.tasks.executions.photos.file', [
                        'household' => $occurrence->household_id,
                        'task' => $occurrence->task_id,
                        'photo' => $photo->id,
                    ], 'households/'.$occurrence->household_id.'/tasks/executions/'.$occurrence->task_id.'/photos/'.$photo->id),
                ])->values()->all()
                : null,
            'links' => [
                'task' => $task !== null ? $this->taskUrl($request, 'households.tasks.show', [
                    'household' => $occurrence->household_id,
                    'task' => $task->id,
                ], 'households/'.$occurrence->household_id.'/tasks/'.$task->id) : null,
                'execution' => $task !== null ? $this->taskUrl($request, 'households.tasks.executions.show', [
                    'household' => $occurrence->household_id,
                    'task' => $task->id,
                    'occurrence_id' => $occurrence->id,
                ], 'households/'.$occurrence->household_id.'/tasks/executions/'.$task->id) : null,
                'history' => $this->taskUrl($request, 'households.tasks.history.show', [
                    'household' => $occurrence->household_id,
                    'occurrence' => $occurrence->id,
                ], 'households/'.$occurrence->household_id.'/tasks/history/'.$occurrence->id),
            ],
        ];
    }
}
