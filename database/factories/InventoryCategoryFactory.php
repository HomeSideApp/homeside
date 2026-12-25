<?php

namespace Database\Factories;

use App\Enums\Inventory\InventoryCategoryKind;
use App\Models\Household;
use App\Models\InventoryCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<InventoryCategory>
 */
class InventoryCategoryFactory extends Factory
{
    protected $model = InventoryCategory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->word().' '.fake()->unique()->word());

        return [
            'household_id' => Household::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'icon' => 'Package',
            'color' => '#64748B',
            'kind' => fake()->randomElement(InventoryCategoryKind::cases()),
            'sort_order' => 0,
        ];
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => ['household_id' => $household->id]);
    }

    public function ofKind(InventoryCategoryKind $kind): static
    {
        return $this->state(fn (): array => ['kind' => $kind]);
    }
}
