<?php

namespace Database\Factories;

use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Models\Household;
use App\Models\Task;
use App\Models\TaskOccurrence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskOccurrence>
 */
class TaskOccurrenceFactory extends Factory
{
    protected $model = TaskOccurrence::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $date = now()->toDateString();

        return [
            'household_id' => Household::factory(),
            'task_id' => Task::factory(),
            'due_date' => $date,
            'due_time' => '09:00:00',
            'original_due_date' => $date,
            'original_due_time' => '09:00:00',
            'status' => TaskOccurrenceStatus::Pending,
            'reschedule_scope' => null,
            'assigned_member_id' => null,
            'started_at' => null,
            'paused_at' => null,
            'completed_at' => null,
            'completed_by_member_id' => null,
            'real_duration_minutes' => null,
            'result' => null,
            'final_equipment_status' => null,
            'measurements' => null,
            'notes' => null,
            'real_cost_minor' => null,
            'currency' => null,
            'paid_by_member_id' => null,
            'economic_transaction_id' => null,
            'legacy_source_type' => null,
            'legacy_source_id' => null,
        ];
    }

    public function forTask(Task $task): static
    {
        return $this->state(fn (): array => [
            'household_id' => $task->household_id,
            'task_id' => $task->id,
        ]);
    }
}
