<?php

namespace App\Models;

use Database\Factories\TaskOccurrenceStepFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Per-occurrence completion state of a checklist step.
 *
 * @property string $id
 * @property string $occurrence_id
 * @property string $checklist_step_id
 * @property Carbon|null $completed_at
 * @property string|null $completed_by_member_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TaskOccurrence $occurrence
 * @property-read TaskChecklistStep $checklistStep
 * @property-read HouseholdMember|null $completedByMember
 *
 * @mixin Model
 */
class TaskOccurrenceStep extends Model
{
    /** @use HasFactory<TaskOccurrenceStepFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'occurrence_id',
        'checklist_step_id',
        'completed_at',
        'completed_by_member_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<TaskOccurrence, $this> */
    public function occurrence(): BelongsTo
    {
        return $this->belongsTo(TaskOccurrence::class, 'occurrence_id');
    }

    /** @return BelongsTo<TaskChecklistStep, $this> */
    public function checklistStep(): BelongsTo
    {
        return $this->belongsTo(TaskChecklistStep::class, 'checklist_step_id');
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function completedByMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'completed_by_member_id');
    }
}
