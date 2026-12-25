<?php

namespace Database\Factories;

use App\Enums\Inventory\InventoryRelationType;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryItemRelation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryItemRelation>
 */
class InventoryItemRelationFactory extends Factory
{
    protected $model = InventoryItemRelation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_item_id' => InventoryItem::factory(),
            'related_item_id' => null,
            'type' => fake()->randomElement(InventoryRelationType::cases()),
            'quantity' => fake()->optional()->randomFloat(2, 1, 5),
            'replacement_interval_days' => fake()->optional()->numberBetween(30, 365),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (InventoryItemRelation $relation): void {
            if ($relation->getAttribute('related_item_id') !== null) {
                return;
            }

            $householdId = InventoryItem::query()
                ->whereKey($relation->inventory_item_id)
                ->value('household_id');

            $relation->related_item_id = InventoryItem::factory()->create([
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
}
