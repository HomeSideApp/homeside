<?php

namespace Database\Factories;

use App\Models\Household;
use App\Models\InventoryActivityLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryActivityLog>
 */
class InventoryActivityLogFactory extends Factory
{
    protected $model = InventoryActivityLog::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'subject_type' => null,
            'subject_id' => null,
            'actor_id' => null,
            'type' => 'created',
            'description' => fake()->optional()->sentence(),
            'meta' => null,
        ];
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => ['household_id' => $household->id]);
    }
}
