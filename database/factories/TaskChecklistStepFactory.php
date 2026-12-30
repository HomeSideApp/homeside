<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskChecklistStep;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskChecklistStep>
 */
class TaskChecklistStepFactory extends Factory
{
    protected $model = TaskChecklistStep::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'title' => ucfirst(fake()->sentence(2)),
            'instructions' => fake()->optional()->sentence(),
            'assigned_member_id' => null,
            'estimated_minutes' => fake()->optional()->numberBetween(5, 60),
            'is_required' => false,
            'position' => 0,
            'completed_at' => null,
            'completed_by_member_id' => null,
        ];
    }
}
