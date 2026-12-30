<?php

namespace App\Services\Tasks;

use App\Data\Tasks\TaskChecklistStepData;
use App\Data\Tasks\TaskDocumentData;
use App\Data\Tasks\TaskMaterialData;
use App\Data\Tasks\TaskReminderRuleData;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\InventoryItem;
use App\Models\Task;
use App\Models\TaskChecklistStep;
use App\Models\TaskMaterial;
use App\Models\TaskOccurrence;
use App\Models\TaskReminderRule;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Writes the nested task payload blocks consistently, replacing or updating
 * child rows without leaving orphaned records behind.
 */
final class TaskNestedStateWriter
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskRotationManager $rotations,
        private readonly TaskDocumentStorage $documents,
    ) {}

    /**
     * @param  list<TaskChecklistStepData>  $steps
     */
    public function writeChecklistSteps(Task $task, array $steps, bool $replace = false): void
    {
        $existing = $replace
            ? $task->checklistSteps()->get()->keyBy('id')
            : collect();
        $kept = [];

        foreach ($steps as $index => $step) {
            if ($step->title === '') {
                throw ValidationException::withMessages([
                    'checklist_steps.'.$index.'.title' => 'The step title is required.',
                ]);
            }
            $this->guard->assertHouseholdMember($task->household, $step->assignedMemberId, 'checklist_steps.'.$index.'.assigned_member_id');

            if ($step->id !== null && $existing->has($step->id)) {
                $model = $existing->get($step->id);
                $model->update($step->toModelAttributes());
            } else {
                if ($step->id !== null && $replace) {
                    throw ValidationException::withMessages([
                        'checklist_steps.'.$index.'.id' => 'The checklist step does not belong to this task.',
                    ]);
                }
                $model = TaskChecklistStep::query()->create(array_merge(
                    ['task_id' => $task->id],
                    $step->toModelAttributes(),
                ));
            }
            $kept[] = $model->id;
        }

        if ($replace) {
            TaskChecklistStep::query()
                ->where('task_id', $task->id)
                ->whereNotIn('id', $kept)
                ->delete();
        }

        $activeOccurrences = TaskOccurrence::query()
            ->where('task_id', $task->id)
            ->whereIn('status', [
                TaskOccurrenceStatus::Pending->value,
                TaskOccurrenceStatus::InProgress->value,
                TaskOccurrenceStatus::Paused->value,
            ])
            ->get();
        foreach ($activeOccurrences as $occurrence) {
            foreach ($kept as $stepId) {
                $occurrence->occurrenceSteps()->firstOrCreate(['checklist_step_id' => $stepId]);
            }
        }
    }

    /**
     * @param  list<TaskMaterialData>  $materials
     */
    public function writeMaterials(
        Task $task,
        array $materials,
        Household $household,
        ?string $defaultCurrency = null,
        bool $replace = false,
    ): void {
        $existing = $replace
            ? $task->materials()->get()->keyBy('id')
            : collect();
        $kept = [];

        foreach ($materials as $index => $material) {
            if ($material->quantity <= 0) {
                throw ValidationException::withMessages([
                    'materials.'.$index.'.quantity' => 'The quantity must be greater than zero.',
                ]);
            }

            $item = null;
            if ($material->inventoryItemId !== null) {
                $item = InventoryItem::query()
                    ->where('household_id', $household->id)
                    ->whereKey($material->inventoryItemId)
                    ->first();
                if ($item === null) {
                    throw ValidationException::withMessages([
                        'materials.'.$index.'.inventory_item_id' => 'The inventory item does not belong to this household.',
                    ]);
                }
            }

            $name = $material->name ?? $item?->name;
            if ($name === null || trim($name) === '') {
                throw ValidationException::withMessages([
                    'materials.'.$index.'.name' => 'The material name is required.',
                ]);
            }

            $itemUnit = $item !== null ? $item->unit->value : null;
            $itemCurrency = $item !== null ? $item->currency : null;

            $attributes = [
                'task_id' => $task->id,
                'inventory_item_id' => $material->inventoryItemId,
                'name' => trim($name),
                'quantity' => $material->quantity,
                'unit' => $material->unit ?? $itemUnit,
                'cost_minor' => $material->costMinor,
                'currency' => $material->currency ?? $itemCurrency ?? $defaultCurrency,
                'position' => $material->position,
            ];

            if ($material->id !== null && $existing->has($material->id)) {
                $model = $existing->get($material->id);
                $model->update($attributes);
            } else {
                if ($material->id !== null && $replace) {
                    throw ValidationException::withMessages([
                        'materials.'.$index.'.id' => 'The material does not belong to this task.',
                    ]);
                }
                $model = TaskMaterial::query()->create($attributes);
            }
            $kept[] = $model->id;
        }

        if ($replace) {
            TaskMaterial::query()
                ->where('task_id', $task->id)
                ->whereNotIn('id', $kept)
                ->delete();
        }
    }

    /**
     * @param  list<TaskReminderRuleData>  $rules
     */
    public function writeReminderRules(Task $task, array $rules, Household $household, bool $replace = false): void
    {
        $existing = $replace
            ? TaskReminderRule::query()->where('task_id', $task->id)->get()->keyBy('id')
            : collect();
        $kept = [];

        foreach ($rules as $index => $rule) {
            if ($rule->offsetMinutes === null && $rule->remindAt === null) {
                throw ValidationException::withMessages([
                    'reminder_rules.'.$index => 'A reminder rule needs an offset or an exact date and time.',
                ]);
            }
            if ($rule->offsetMinutes !== null && ! in_array($rule->offsetMinutes, [15, 60, 1440, 4320], true)) {
                throw ValidationException::withMessages([
                    'reminder_rules.'.$index.'.offset_minutes' => 'Unsupported reminder offset.',
                ]);
            }
            foreach ($rule->recipientMemberIds as $memberId) {
                $this->guard->assertHouseholdMember($household, $memberId, 'reminder_rules.'.$index.'.recipient_member_ids');
            }

            if ($rule->id !== null && $existing->has($rule->id)) {
                $model = $existing->get($rule->id);
                $model->update([
                    'offset_minutes' => $rule->offsetMinutes,
                    'remind_at' => $rule->remindAt,
                    'is_active' => $rule->isActive,
                ]);
            } else {
                $model = TaskReminderRule::query()->create([
                    'task_id' => $task->id,
                    'offset_minutes' => $rule->offsetMinutes,
                    'remind_at' => $rule->remindAt,
                    'is_active' => $rule->isActive,
                ]);
            }

            $model->recipients()->whereNotIn('household_member_id', $rule->recipientMemberIds)->delete();
            foreach ($rule->recipientMemberIds as $memberId) {
                if (! HouseholdMember::query()->whereKey($memberId)->exists()) {
                    continue;
                }
                $model->recipients()->firstOrCreate(['household_member_id' => $memberId]);
            }
            $kept[] = $model->id;
        }

        if ($replace) {
            TaskReminderRule::query()
                ->where('task_id', $task->id)
                ->whereNotIn('id', $kept)
                ->delete();
        }
    }

    /**
     * @param  list<TaskDocumentData>  $documents
     */
    public function writeDocuments(
        Task $task,
        array $documents,
        User $actor,
        bool $replace = false,
        ?string $occurrenceId = null,
    ): void {
        if ($replace) {
            $task->documents()->whereNull('occurrence_id')->delete();
        }

        foreach ($documents as $document) {
            $this->documents->store($task, $document, $actor, $occurrenceId);
        }
    }

    /**
     * @param  list<string>  $memberIds
     */
    public function writeRotation(Task $task, array $memberIds): void
    {
        $rotation = $this->rotations->syncRotation($task, $memberIds);
        if ($rotation !== null && $task->assigned_member_id === null) {
            $task->update(['assigned_member_id' => $rotation->next_member_id]);
        }
    }
}
