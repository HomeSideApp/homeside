<?php

namespace Database\Factories;

use App\Models\HouseholdMember;
use App\Models\TaskRotation;
use App\Models\TaskRotationMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskRotationMember>
 */
class TaskRotationMemberFactory extends Factory
{
    protected $model = TaskRotationMember::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_rotation_id' => TaskRotation::factory(),
            'household_member_id' => HouseholdMember::factory(),
            'position' => 0,
        ];
    }
}
