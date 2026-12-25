<?php

namespace Database\Factories;

use App\Models\Household;
use App\Models\InventoryAlertDispatch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<InventoryAlertDispatch>
 */
class InventoryAlertDispatchFactory extends Factory
{
    protected $model = InventoryAlertDispatch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'alert_key' => 'alert-'.Str::uuid()->toString(),
            'dispatched_at' => now(),
        ];
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => ['household_id' => $household->id]);
    }
}
