<?php

namespace Database\Factories;

use App\Enums\Inventory\InventoryIncidentImpact;
use App\Enums\Inventory\InventoryIncidentStatus;
use App\Models\Household;
use App\Models\InventoryIncident;
use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryIncident>
 */
class InventoryIncidentFactory extends Factory
{
    protected $model = InventoryIncident::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_item_id' => InventoryItem::factory(),
            'title' => ucfirst(fake()->sentence(3)),
            'occurred_at' => now(),
            'impact' => InventoryIncidentImpact::Limited,
            'description' => fake()->optional()->sentence(),
            'status' => InventoryIncidentStatus::Open,
            'resolved_at' => null,
            'resolution_notes' => null,
            'cost_minor' => null,
            'currency' => null,
            'economic_transaction_id' => null,
            'reported_by' => null,
        ];
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => [
            'inventory_item_id' => InventoryItem::factory()->forHousehold($household),
        ]);
    }

    public function resolved(): static
    {
        return $this->state(fn (): array => [
            'status' => InventoryIncidentStatus::Resolved,
            'resolved_at' => now(),
        ]);
    }
}
