<?php

namespace App\Models;

use Database\Factories\TaskRotationFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Rotation configuration and next member pointer for a task.
 *
 * @property string $id
 * @property string $household_id
 * @property string $task_id
 * @property string|null $next_member_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Household $household
 * @property-read Task $task
 * @property-read HouseholdMember|null $nextMember
 * @property-read Collection<int, TaskRotationMember> $members
 *
 * @mixin Model
 */
class TaskRotation extends Model
{
    /** @use HasFactory<TaskRotationFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'household_id',
        'task_id',
        'next_member_id',
    ];

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /** @return BelongsTo<Task, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function nextMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'next_member_id');
    }

    /** @return HasMany<TaskRotationMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(TaskRotationMember::class, 'task_rotation_id')->orderBy('position');
    }
}
