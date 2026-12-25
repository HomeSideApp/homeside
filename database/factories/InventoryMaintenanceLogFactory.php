<?php

namespace Database\Factories;

use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryMaintenanceLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryMaintenanceLog>
 */
class InventoryMaintenanceLogFactory extends Factory
{
    protected $model = InventoryMaintenanceLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_item_id' => InventoryItem::factory(),
            'maintenance_task_id' => null,
            'completed_at' => now(),
            'completed_by' => null,
            'cost_minor' => null,
            'currency' => null,
            'notes' => fake()->optional()->sentence(),
            'economic_transaction_id' => null,
        ];
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => [
            'inventory_item_id' => InventoryItem::factory()->forHousehold($household),
        ]);
    }
}
