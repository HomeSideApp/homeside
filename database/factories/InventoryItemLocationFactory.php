<?php

namespace Database\Factories;

use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryItemLocation;
use App\Models\InventoryLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryItemLocation>
 */
class InventoryItemLocationFactory extends Factory
{
    protected $model = InventoryItemLocation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_item_id' => InventoryItem::factory(),
            'location_id' => null,
            'quantity' => fake()->randomFloat(2, 0.5, 5),
            'notes' => fake()->optional()->words(3, true),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (InventoryItemLocation $lot): void {
            if ($lot->getAttribute('location_id') !== null) {
                return;
            }

            $householdId = InventoryItem::query()
                ->whereKey($lot->inventory_item_id)
                ->value('household_id');

            $lot->location_id = InventoryLocation::factory()->create([
                'household_id' => (string) $householdId,
            ])->id;
        });
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => [
            'inventory_item_id' => InventoryItem::factory()->forHousehold($household),
        ]);
    }

    public function forItem(InventoryItem $item): static
    {
        return $this->state(fn (): array => ['inventory_item_id' => $item->id]);
    }

    public function at(InventoryLocation $location): static
    {
        return $this->state(fn (): array => [
            'inventory_item_id' => InventoryItem::factory()->forHousehold($location->household),
            'location_id' => $location->id,
        ]);
    }
}
