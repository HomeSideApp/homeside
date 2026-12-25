<?php

namespace Database\Factories;

use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryWarranty;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryWarranty>
 */
class InventoryWarrantyFactory extends Factory
{
    protected $model = InventoryWarranty::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_item_id' => InventoryItem::factory(),
            'name' => 'Warranty '.fake()->word(),
            'provider' => fake()->optional()->company(),
            'starts_at' => now()->subMonth()->toDateString(),
            'expires_at' => now()->addYear()->toDateString(),
            'coverage_terms' => fake()->optional()->sentence(),
            'reminder_days_before' => 30,
            'is_active' => true,
            'document_id' => null,
        ];
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => [
            'inventory_item_id' => InventoryItem::factory()->forHousehold($household),
        ]);
    }
}
