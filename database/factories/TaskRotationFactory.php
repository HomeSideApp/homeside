<?php

namespace Database\Factories;

use App\Models\Household;
use App\Models\Task;
use App\Models\TaskRotation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskRotation>
 */
class TaskRotationFactory extends Factory
{
    protected $model = TaskRotation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'task_id' => Task::factory(),
            'next_member_id' => null,
        ];
    }
}
