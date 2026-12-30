<?php

namespace Database\Factories;

use App\Models\TaskChecklistStep;
use App\Models\TaskOccurrence;
use App\Models\TaskOccurrenceStep;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskOccurrenceStep>
 */
class TaskOccurrenceStepFactory extends Factory
{
    protected $model = TaskOccurrenceStep::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'occurrence_id' => TaskOccurrence::factory(),
            'checklist_step_id' => TaskChecklistStep::factory(),
            'completed_at' => null,
            'completed_by_member_id' => null,
        ];
    }
}
