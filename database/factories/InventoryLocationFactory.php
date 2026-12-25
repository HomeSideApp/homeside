<?php

namespace Database\Factories;

use App\Enums\Inventory\InventoryLocationType;
use App\Models\Household;
use App\Models\InventoryLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryLocation>
 */
class InventoryLocationFactory extends Factory
{
    protected $model = InventoryLocation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = InventoryLocationType::Room;

        return [
            'household_id' => Household::factory(),
            'parent_id' => null,
            'name' => ucfirst(fake()->unique()->word().' '.fake()->unique()->word()),
            'type' => $type,
            'custom_type' => null,
            'path' => '/',
            'depth' => 0,
            'description' => fake()->optional()->sentence(),
            'capacity_slots' => fake()->optional()->numberBetween(1, 50),
            'photo_path' => null,
            'qr_code' => sprintf('LOC-%s-%05d', $type->abbreviation(), fake()->unique()->numberBetween(1, 99999)),
            'sort_order' => 0,
            'last_reviewed_at' => null,
            'created_by' => null,
        ];
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => ['household_id' => $household->id]);
    }

    public function root(): static
    {
        return $this->state(fn (): array => [
            'parent_id' => null,
            'type' => InventoryLocationType::Home,
            'depth' => 0,
        ]);
    }

    public function ofType(InventoryLocationType $type): static
    {
        return $this->state(fn (): array => [
            'type' => $type,
            'qr_code' => sprintf('LOC-%s-%05d', $type->abbreviation(), fake()->unique()->numberBetween(1, 99999)),
        ]);
    }

    public function childOf(InventoryLocation $parent): static
    {
        return $this->state(fn (): array => [
            'household_id' => $parent->household_id,
            'parent_id' => $parent->id,
            'depth' => $parent->depth + 1,
        ]);
    }
}
