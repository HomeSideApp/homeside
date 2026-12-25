<?php

namespace Database\Factories;

use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryItemUnit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<InventoryItemUnit>
 */
class InventoryItemUnitFactory extends Factory
{
    protected $model = InventoryItemUnit::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_item_id' => InventoryItem::factory(),
            'location_id' => null,
            'qr_code' => 'UNIT-'.strtoupper(Str::random(10)),
            'serial_number' => fake()->optional()->bothify('SN-####-????'),
            'condition' => null,
            'notes' => fake()->optional()->sentence(),
        ];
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
}
