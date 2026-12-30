<?php

namespace Database\Factories;

use App\Models\Incident;
use App\Models\IncidentStatusHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IncidentStatusHistory>
 */
class IncidentStatusHistoryFactory extends Factory
{
    protected $model = IncidentStatusHistory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'incident_id' => Incident::factory(),
            'operational_status' => null,
            'status' => null,
            'note' => fake()->optional()->sentence(),
            'changed_by_member_id' => null,
        ];
    }
}
