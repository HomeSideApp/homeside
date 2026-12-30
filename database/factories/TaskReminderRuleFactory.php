<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskReminderRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskReminderRule>
 */
class TaskReminderRuleFactory extends Factory
{
    protected $model = TaskReminderRule::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'offset_minutes' => 60,
            'remind_at' => null,
            'is_active' => true,
        ];
    }
}
