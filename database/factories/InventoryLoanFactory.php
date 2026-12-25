<?php

namespace Database\Factories;

use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryLoan>
 */
class InventoryLoanFactory extends Factory
{
    protected $model = InventoryLoan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_item_id' => InventoryItem::factory(),
            'quantity' => 1,
            'contact_id' => null,
            'borrower_name' => fake()->name(),
            'loaned_at' => now(),
            'expected_return_at' => now()->addWeek(),
            'returned_quantity' => 0,
            'returned_at' => null,
            'notes' => fake()->optional()->sentence(),
            'created_by' => null,
        ];
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => [
            'inventory_item_id' => InventoryItem::factory()->forHousehold($household),
        ]);
    }
}
