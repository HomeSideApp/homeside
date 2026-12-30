<?php

namespace Database\Factories;

use App\Enums\Tasks\TaskKind;
use App\Models\TaskTemplate;
use App\Models\TaskTemplateItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskTemplateItem>
 */
class TaskTemplateItemFactory extends Factory
{
    protected $model = TaskTemplateItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'template_id' => TaskTemplate::factory(),
            'position' => 0,
            'kind' => TaskKind::Task,
            'title' => ucfirst(fake()->sentence(2)),
            'description' => fake()->optional()->sentence(),
            'category' => null,
            'priority' => null,
            'maintenance_type' => null,
            'estimated_minutes' => null,
            'inventory_item_id' => null,
            'location_id' => null,
            'professional_contact_id' => null,
            'steps' => null,
        ];
    }
}
