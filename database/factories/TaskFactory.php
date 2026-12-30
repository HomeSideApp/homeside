<?php

namespace Database\Factories;

use App\Enums\Tasks\TaskCategory;
use App\Enums\Tasks\TaskExecutionMode;
use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskPriority;
use App\Enums\Tasks\TaskState;
use App\Models\Household;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    protected $model = Task::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'household_id' => Household::factory(),
            'kind' => TaskKind::Task,
            'routine_mode' => null,
            'title' => ucfirst(fake()->sentence(3)),
            'description' => fake()->optional()->sentence(),
            'category' => TaskCategory::Cleaning,
            'priority' => TaskPriority::Normal,
            'state' => TaskState::Pending,
            'due_date' => now()->toDateString(),
            'due_time' => null,
            'assigned_member_id' => null,
            'estimated_minutes' => null,
            'execution_mode' => TaskExecutionMode::Sequential,
            'recurrence_mode' => null,
            'recurrence_frequency' => null,
            'recurrence_interval' => null,
            'recurrence_starts_at' => null,
            'recurrence_weekdays' => null,
            'recurrence_ends_at' => null,
            'recurrence_next_at' => null,
            'inventory_item_id' => null,
            'location_id' => null,
            'maintenance_type' => null,
            'expected_measurement_label' => null,
            'expected_measurement_value' => null,
            'expected_measurement_unit' => null,
            'measurement_mandatory' => false,
            'incident_id' => null,
            'professional_contact_id' => null,
            'appointment_at' => null,
            'budget_minor' => null,
            'material_cost_minor' => null,
            'currency' => null,
            'economic_transaction_id' => null,
            'template_id' => null,
            'paused_at' => null,
            'archived_at' => null,
            'completed_at' => null,
            'created_by_member_id' => null,
            'legacy_source_type' => null,
            'legacy_source_id' => null,
        ];
    }

    public function forHousehold(Household $household): static
    {
        return $this->state(fn (): array => ['household_id' => $household->id]);
    }
}
