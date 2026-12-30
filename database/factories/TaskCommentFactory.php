<?php

namespace Database\Factories;

use App\Models\Household;
use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskComment>
 */
class TaskCommentFactory extends Factory
{
    protected $model = TaskComment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'task_id' => Task::factory(),
            'incident_id' => null,
            'parent_id' => null,
            'author_member_id' => null,
            'body' => fake()->sentence(),
        ];
    }
}
