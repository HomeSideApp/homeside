<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskMaterial>
 */
class TaskMaterialFactory extends Factory
{
    protected $model = TaskMaterial::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'inventory_item_id' => null,
            'name' => ucfirst(fake()->word()),
            'quantity' => 1,
            'unit' => 'ud',
            'cost_minor' => null,
            'currency' => null,
            'position' => 0,
        ];
    }
}
