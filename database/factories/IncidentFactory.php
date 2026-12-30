<?php

namespace Database\Factories;

use App\Enums\IncidentOperationalStatus;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Models\Household;
use App\Models\Incident;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Incident>
 */
class IncidentFactory extends Factory
{
    protected $model = Incident::class;

    protected static int $sequence = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        static::$sequence = (static::$sequence % 999) + 1;

        return [
            'household_id' => Household::factory(),
            'number' => sprintf('INC-%03d', static::$sequence),
            'title' => ucfirst(fake()->sentence(3)),
            'description' => fake()->optional()->sentence(),
            'detected_on' => now()->toDateString(),
            'severity' => IncidentSeverity::Medium,
            'operational_status' => IncidentOperationalStatus::Working,
            'status' => IncidentStatus::Open,
            'resolved_at' => null,
            'resolved_by_member_id' => null,
            'resolution_notes' => null,
            'cost_minor' => null,
            'currency' => null,
            'economic_transaction_id' => null,
            'inventory_item_id' => null,
            'location_id' => null,
            'created_by_member_id' => null,
            'legacy_source_type' => null,
            'legacy_source_id' => null,
        ];
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => ['household_id' => $household->id]);
    }

    public function resolved(): static
    {
        return $this->state(fn (): array => [
            'status' => IncidentStatus::Resolved,
            'resolved_at' => now(),
        ]);
    }
}
