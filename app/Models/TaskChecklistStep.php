<?php

namespace App\Models;

use Database\Factories\TaskChecklistStepFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Checklist step belonging to a task.
 *
 * @property string $id
 * @property string $task_id
 * @property string $title
 * @property string|null $instructions
 * @property string|null $assigned_member_id
 * @property int|null $estimated_minutes
 * @property bool $is_required
 * @property int $position
 * @property Carbon|null $completed_at
 * @property string|null $completed_by_member_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Task $task
 * @property-read HouseholdMember|null $assignedMember
 * @property-read HouseholdMember|null $completedByMember
 * @property-read Collection<int, TaskOccurrenceStep> $occurrenceSteps
 *
 * @mixin Model
 */
class TaskChecklistStep extends Model
{
    /** @use HasFactory<TaskChecklistStepFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'task_id',
        'title',
        'instructions',
        'assigned_member_id',
        'estimated_minutes',
        'is_required',
        'position',
        'completed_at',
        'completed_by_member_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estimated_minutes' => 'integer',
            'is_required' => 'boolean',
            'position' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Task, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function assignedMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'assigned_member_id');
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function completedByMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'completed_by_member_id');
    }

    /** @return HasMany<TaskOccurrenceStep, $this> */
    public function occurrenceSteps(): HasMany
    {
        return $this->hasMany(TaskOccurrenceStep::class, 'checklist_step_id');
    }
}
