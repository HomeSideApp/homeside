<?php

namespace Database\Factories;

use App\Models\Incident;
use App\Models\IncidentPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IncidentPhoto>
 */
class IncidentPhotoFactory extends Factory
{
    protected $model = IncidentPhoto::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'incident_id' => Incident::factory(),
            'disk' => 'local',
            'path' => 'incidents/'.fake()->uuid().'.jpg',
            'mime' => 'image/jpeg',
            'size' => fake()->numberBetween(1000, 500000),
            'original_filename' => 'foto.jpg',
            'sort_order' => 0,
            'uploaded_by_member_id' => null,
        ];
    }
}
