<?php

namespace Database\Factories;

use App\Enums\Inventory\InventoryMaintenanceFrequency;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryMaintenanceTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryMaintenanceTask>
 */
class InventoryMaintenanceTaskFactory extends Factory
{
    protected $model = InventoryMaintenanceTask::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_item_id' => InventoryItem::factory(),
            'name' => ucfirst(fake()->word().' '.fake()->word()),
            'frequency' => InventoryMaintenanceFrequency::Monthly,
            'interval_value' => null,
            'interval_unit' => null,
            'next_due_at' => now()->addMonth(),
            'responsible_member_id' => null,
            'reminder_days_before' => 7,
            'notes' => fake()->optional()->sentence(),
            'is_active' => true,
            'last_completed_at' => null,
        ];
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => [
            'inventory_item_id' => InventoryItem::factory()->forHousehold($household),
        ]);
    }
}
