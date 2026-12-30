<?php

namespace App\Models;

use Database\Factories\TaskReminderRuleFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Reminder rule configured on a task.
 *
 * @property string $id
 * @property string $task_id
 * @property int|null $offset_minutes
 * @property Carbon|null $remind_at
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Task $task
 * @property-read Collection<int, TaskReminderRecipient> $recipients
 * @property-read Collection<int, TaskReminderDispatch> $dispatches
 *
 * @mixin Model
 */
class TaskReminderRule extends Model
{
    /** @use HasFactory<TaskReminderRuleFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'task_id',
        'offset_minutes',
        'remind_at',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'offset_minutes' => 'integer',
            'remind_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Task, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** @return HasMany<TaskReminderRecipient, $this> */
    public function recipients(): HasMany
    {
        return $this->hasMany(TaskReminderRecipient::class, 'task_reminder_rule_id');
    }

    /** @return HasMany<TaskReminderDispatch, $this> */
    public function dispatches(): HasMany
    {
        return $this->hasMany(TaskReminderDispatch::class, 'task_reminder_rule_id');
    }
}
