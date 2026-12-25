<?php

namespace Database\Factories;

use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryRestockRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryRestockRule>
 */
class InventoryRestockRuleFactory extends Factory
{
    protected $model = InventoryRestockRule::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_item_id' => InventoryItem::factory(),
            'min_quantity' => 1,
            'target_quantity' => 5,
            'warning_threshold' => 2,
            'default_shopping_list_id' => null,
            'alerts_enabled' => true,
            'auto_add_to_shopping_list' => true,
            'last_alerted_at' => null,
        ];
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => [
            'inventory_item_id' => InventoryItem::factory()->forHousehold($household),
        ]);
    }
}
