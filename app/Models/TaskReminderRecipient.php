<?php

namespace App\Models;

use Database\Factories\TaskReminderRecipientFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Member recipient of a task reminder rule.
 *
 * @property string $id
 * @property string $task_reminder_rule_id
 * @property string $household_member_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TaskReminderRule $reminderRule
 * @property-read HouseholdMember $member
 *
 * @mixin Model
 */
class TaskReminderRecipient extends Model
{
    /** @use HasFactory<TaskReminderRecipientFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'task_reminder_rule_id',
        'household_member_id',
    ];

    /** @return BelongsTo<TaskReminderRule, $this> */
    public function reminderRule(): BelongsTo
    {
        return $this->belongsTo(TaskReminderRule::class, 'task_reminder_rule_id');
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'household_member_id');
    }
}
