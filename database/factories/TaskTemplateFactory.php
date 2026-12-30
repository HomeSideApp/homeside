<?php

namespace Database\Factories;

use App\Models\Household;
use App\Models\TaskTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskTemplate>
 */
class TaskTemplateFactory extends Factory
{
    protected $model = TaskTemplate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'name' => ucfirst(fake()->sentence(2)),
            'description' => fake()->optional()->sentence(),
            'category' => null,
            'suggested_frequency' => null,
            'recurrence_frequency' => null,
            'recurrence_interval' => null,
            'created_by_member_id' => null,
        ];
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => ['household_id' => $household->id]);
    }
}
