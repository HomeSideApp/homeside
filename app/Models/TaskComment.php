<?php

namespace App\Models;

use Database\Factories\TaskCommentFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Threaded comment on a task or incident.
 *
 * @property string $id
 * @property string $household_id
 * @property string|null $task_id
 * @property string|null $incident_id
 * @property string|null $parent_id
 * @property string|null $author_member_id
 * @property string $body
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Household $household
 * @property-read Task|null $task
 * @property-read Incident|null $incident
 * @property-read TaskComment|null $parent
 * @property-read HouseholdMember|null $authorMember
 * @property-read Collection<int, TaskComment> $replies
 *
 * @mixin Model
 */
class TaskComment extends Model
{
    /** @use HasFactory<TaskCommentFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'household_id',
        'task_id',
        'incident_id',
        'parent_id',
        'author_member_id',
        'body',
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

    /** @return BelongsTo<Incident, $this> */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    /** @return BelongsTo<TaskComment, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function authorMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'author_member_id');
    }

    /** @return HasMany<TaskComment, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('created_at');
    }
}
