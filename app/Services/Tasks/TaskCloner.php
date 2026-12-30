<?php

namespace App\Services\Tasks;

use App\Enums\Tasks\TaskState;
use App\Models\Task;
use App\Models\TaskReminderRule;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Clones a task configuration into a fresh pending task without copying history.
 */
final class TaskCloner
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskOccurrenceManager $occurrences,
        private readonly TaskRotationManager $rotations,
    ) {}

    /** @param array<string, mixed> $overrides */
    public function clone(Task $source, User $actor, array $overrides = []): Task
    {
        return DB::transaction(function () use ($source, $actor, $overrides): Task {
            $member = $this->guard->member($actor, $source->household);
            $copyChecklist = (bool) ($overrides['copy_checklist_steps'] ?? true);
            $copyMaterials = (bool) ($overrides['copy_materials'] ?? true);
            $copyRotation = (bool) ($overrides['copy_rotation'] ?? true);
            $copyReminders = (bool) ($overrides['copy_reminder_rules'] ?? true);
            unset(
                $overrides['copy_checklist_steps'],
                $overrides['copy_materials'],
                $overrides['copy_rotation'],
                $overrides['copy_reminder_rules'],
            );

            $attributes = array_merge([
                'household_id' => $source->household_id,
                'kind' => $source->kind,
                'routine_mode' => $source->routine_mode,
                'title' => $source->title,
                'description' => $source->description,
                'category' => $source->category,
                'priority' => $source->priority,
                'state' => TaskState::Pending,
                'due_date' => $source->due_date?->toDateString(),
                'due_time' => $source->due_time,
                'assigned_member_id' => $source->assigned_member_id,
                'estimated_minutes' => $source->estimated_minutes,
                'execution_mode' => $source->execution_mode,
                'recurrence_mode' => $source->recurrence_mode,
                'recurrence_frequency' => $source->recurrence_frequency,
                'recurrence_interval' => $source->recurrence_interval,
                'recurrence_starts_at' => $source->recurrence_starts_at?->toDateString(),
                'recurrence_weekdays' => $source->recurrence_weekdays,
                'recurrence_ends_at' => $source->recurrence_ends_at?->toDateString(),
                'inventory_item_id' => $source->inventory_item_id,
                'location_id' => $source->location_id,
                'maintenance_type' => $source->maintenance_type,
                'expected_measurement_label' => $source->expected_measurement_label,
                'expected_measurement_value' => $source->expected_measurement_value,
                'expected_measurement_unit' => $source->expected_measurement_unit,
                'measurement_mandatory' => $source->measurement_mandatory,
                'incident_id' => $source->incident_id,
                'professional_contact_id' => $source->professional_contact_id,
                'appointment_at' => $source->appointment_at,
                'budget_minor' => $source->budget_minor,
                'material_cost_minor' => $source->material_cost_minor,
                'currency' => $source->currency,
                'template_id' => $source->template_id,
                'paused_at' => null,
                'archived_at' => null,
                'completed_at' => null,
                'created_by_member_id' => $member?->id,
            ], $overrides);

            $task = Task::query()->create($attributes);

            if ($copyChecklist) {
                foreach ($source->checklistSteps()->get() as $index => $step) {
                    $task->checklistSteps()->create([
                        'title' => $step->title,
                        'instructions' => $step->instructions,
                        'assigned_member_id' => $step->assigned_member_id,
                        'estimated_minutes' => $step->estimated_minutes,
                        'is_required' => $step->is_required,
                        'position' => $step->position ?? $index,
                        'completed_at' => null,
                        'completed_by_member_id' => null,
                    ]);
                }
            }

            if ($copyMaterials) {
                foreach ($source->materials()->get() as $material) {
                    $task->materials()->create([
                        'inventory_item_id' => $material->inventory_item_id,
                        'name' => $material->name,
                        'quantity' => $material->quantity,
                        'unit' => $material->unit,
                        'cost_minor' => $material->cost_minor,
                        'currency' => $material->currency,
                        'position' => $material->position,
                    ]);
                }
            }

            if ($copyRotation) {
                $memberIds = $this->rotations->memberIds($source);
                if ($memberIds !== []) {
                    $rotation = $this->rotations->syncRotation($task, $memberIds);
                    if ($rotation !== null && ! array_key_exists('assigned_member_id', $overrides)) {
                        $task->update(['assigned_member_id' => $rotation->next_member_id]);
                    }
                }
            }

            if ($copyReminders) {
                foreach (TaskReminderRule::query()->where('task_id', $source->id)->with('recipients')->get() as $rule) {
                    $copy = TaskReminderRule::query()->create([
                        'task_id' => $task->id,
                        'offset_minutes' => $rule->offset_minutes,
                        'remind_at' => $rule->remind_at,
                        'is_active' => $rule->is_active,
                    ]);
                    foreach ($rule->recipients as $recipient) {
                        $copy->recipients()->create(['household_member_id' => $recipient->household_member_id]);
                    }
                }
            }

            $this->occurrences->ensureInitialOccurrence($task->refresh());

            return $task->refresh()->load([
                'checklistSteps',
                'materials',
                'rotation.members',
                'reminderRules.recipients',
                'occurrences',
            ]);
        });
    }
}
