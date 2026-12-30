<?php

namespace Database\Factories;

use App\Enums\Tasks\TaskDocumentKind;
use App\Models\Household;
use App\Models\Task;
use App\Models\TaskDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskDocument>
 */
class TaskDocumentFactory extends Factory
{
    protected $model = TaskDocument::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'task_id' => Task::factory(),
            'occurrence_id' => null,
            'kind' => TaskDocumentKind::Other,
            'title' => fake()->optional()->sentence(2),
            'disk' => 'local',
            'path' => 'tasks/'.fake()->uuid().'.pdf',
            'mime' => 'application/pdf',
            'size' => fake()->numberBetween(1000, 500000),
            'uploaded_by_member_id' => null,
            'linked_document_type' => null,
            'linked_document_id' => null,
        ];
    }
}
