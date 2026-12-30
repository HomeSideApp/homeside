<?php

namespace Database\Factories;

use App\Models\TaskOccurrence;
use App\Models\TaskOccurrenceMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskOccurrenceMaterial>
 */
class TaskOccurrenceMaterialFactory extends Factory
{
    protected $model = TaskOccurrenceMaterial::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'occurrence_id' => TaskOccurrence::factory(),
            'task_material_id' => null,
            'inventory_item_id' => null,
            'name' => ucfirst(fake()->word()),
            'quantity' => 1,
            'unit' => 'ud',
            'cost_minor' => null,
            'currency' => null,
            'stock_discounted_at' => null,
        ];
    }
}
