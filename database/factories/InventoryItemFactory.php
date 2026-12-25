<?php

namespace Database\Factories;

use App\Enums\Inventory\InventoryItemCondition;
use App\Enums\Inventory\InventoryItemLifecycleStatus;
use App\Enums\Inventory\InventoryOwnerType;
use App\Enums\Inventory\InventoryUnit;
use App\Models\Household;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryItem>
 */
class InventoryItemFactory extends Factory
{
    protected $model = InventoryItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'category_id' => null,
            'name' => ucfirst(fake()->word().' '.fake()->word().' '.fake()->word()),
            'description' => fake()->optional()->sentence(),
            'code' => sprintf('HS-INV-%04d', fake()->unique()->numberBetween(1, 9999)),
            'barcode' => null,
            'quantity' => fake()->randomFloat(2, 0, 10),
            'unit' => fake()->randomElement(InventoryUnit::cases()),
            'condition' => fake()->randomElement(InventoryItemCondition::cases()),
            'lifecycle_status' => InventoryItemLifecycleStatus::Active,
            'archived_at' => null,
            'archive_reason' => null,
            'replaced_by_item_id' => null,
            'owner_type' => InventoryOwnerType::Household,
            'owner_member_id' => null,
            'tags' => null,
            'manufacturer' => fake()->optional()->company(),
            'model' => fake()->optional()->bothify('MOD-###'),
            'serial_number' => null,
            'manufacturer_ref' => null,
            'manufactured_at' => null,
            'manufacturer_url' => null,
            'specs' => null,
            'acquired_at' => null,
            'purchase_price_minor' => null,
            'currency' => null,
            'supplier' => null,
            'acquisition_method' => null,
            'condition_at_acquisition' => null,
            'economic_transaction_id' => null,
            'installed_at' => null,
            'commissioned_at' => null,
            'installer_name' => null,
            'installation_cost_minor' => null,
            'installation_economic_transaction_id' => null,
            'notes' => fake()->optional()->sentence(),
            'last_reviewed_at' => null,
            'created_by' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (InventoryItem $item): void {
            if ($item->category_id === null) {
                $item->category_id = InventoryCategory::factory()->create([
                    'household_id' => (string) $item->household_id,
                ])->id;
            }
        });
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => ['household_id' => $household->id]);
    }

    public function withCategory(InventoryCategory $category): static
    {
        return $this->state(fn (): array => [
            'household_id' => $category->household_id,
            'category_id' => $category->id,
        ]);
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'lifecycle_status' => InventoryItemLifecycleStatus::Active,
            'archived_at' => null,
            'archive_reason' => null,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => [
            'lifecycle_status' => InventoryItemLifecycleStatus::Archived,
            'archived_at' => now(),
        ]);
    }
}
