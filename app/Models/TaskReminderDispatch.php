<?php

namespace App\Models;

use Database\Factories\TaskReminderDispatchFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Dispatch marker preventing duplicate reminders per rule and occurrence.
 *
 * @property string $id
 * @property string $household_id
 * @property string $task_reminder_rule_id
 * @property string|null $task_occurrence_id
 * @property string $alert_key
 * @property Carbon $dispatched_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Household $household
 * @property-read TaskReminderRule $reminderRule
 * @property-read TaskOccurrence|null $occurrence
 *
 * @mixin Model
 */
class TaskReminderDispatch extends Model
{
    /** @use HasFactory<TaskReminderDispatchFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'household_id',
        'task_reminder_rule_id',
        'task_occurrence_id',
        'alert_key',
        'dispatched_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dispatched_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /** @return BelongsTo<TaskReminderRule, $this> */
    public function reminderRule(): BelongsTo
    {
        return $this->belongsTo(TaskReminderRule::class, 'task_reminder_rule_id');
    }

    /** @return BelongsTo<TaskOccurrence, $this> */
    public function occurrence(): BelongsTo
    {
        return $this->belongsTo(TaskOccurrence::class, 'task_occurrence_id');
    }
}
