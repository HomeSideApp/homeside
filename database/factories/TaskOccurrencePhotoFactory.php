<?php

namespace Database\Factories;

use App\Models\TaskOccurrence;
use App\Models\TaskOccurrencePhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskOccurrencePhoto>
 */
class TaskOccurrencePhotoFactory extends Factory
{
    protected $model = TaskOccurrencePhoto::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'occurrence_id' => TaskOccurrence::factory(),
            'disk' => 'local',
            'path' => 'tasks/'.fake()->uuid().'.jpg',
            'mime' => 'image/jpeg',
            'size' => fake()->numberBetween(1000, 500000),
            'original_filename' => 'foto.jpg',
            'sort_order' => 0,
            'uploaded_by_member_id' => null,
        ];
    }
}
