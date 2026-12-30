<?php

namespace Database\Factories;

use App\Models\Household;
use App\Models\TaskReminderDispatch;
use App\Models\TaskReminderRule;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TaskReminderDispatch>
 */
class TaskReminderDispatchFactory extends Factory
{
    protected $model = TaskReminderDispatch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'task_reminder_rule_id' => TaskReminderRule::factory(),
            'task_occurrence_id' => null,
            'alert_key' => 'task-reminder:'.Str::uuid()->toString(),
            'dispatched_at' => now(),
        ];
    }
}
