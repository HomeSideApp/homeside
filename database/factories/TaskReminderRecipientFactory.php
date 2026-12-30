<?php

namespace Database\Factories;

use App\Models\HouseholdMember;
use App\Models\TaskReminderRecipient;
use App\Models\TaskReminderRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskReminderRecipient>
 */
class TaskReminderRecipientFactory extends Factory
{
    protected $model = TaskReminderRecipient::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_reminder_rule_id' => TaskReminderRule::factory(),
            'household_member_id' => HouseholdMember::factory(),
        ];
    }
}
