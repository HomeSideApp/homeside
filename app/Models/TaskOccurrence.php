<?php

namespace App\Models;

use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskRescheduleScope;
use App\Enums\Tasks\TaskResult;
use Database\Factories\TaskOccurrenceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Scheduled or completed execution occurrence of a task.
 *
 * @property string $id
 * @property string $household_id
 * @property string $task_id
 * @property Carbon $due_date
 * @property string|null $due_time
 * @property Carbon|null $original_due_date
 * @property string|null $original_due_time
 * @property TaskOccurrenceStatus $status
 * @property TaskRescheduleScope|null $reschedule_scope
 * @property string|null $assigned_member_id
 * @property Carbon|null $started_at
 * @property Carbon|null $paused_at
 * @property Carbon|null $completed_at
 * @property string|null $completed_by_member_id
 * @property int|null $real_duration_minutes
 * @property TaskResult|null $result
 * @property string|null $final_equipment_status
 * @property array<string, mixed>|null $measurements
 * @property string|null $notes
 * @property int|null $real_cost_minor
 * @property string|null $currency
 * @property string|null $paid_by_member_id
 * @property string|null $economic_transaction_id
 * @property string|null $legacy_source_type
 * @property string|null $legacy_source_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Household $household
 * @property-read Task $task
 * @property-read HouseholdMember|null $assignedMember
 * @property-read HouseholdMember|null $completedByMember
 * @property-read HouseholdMember|null $paidByMember
 * @property-read EconomicTransaction|null $economicTransaction
 * @property-read Collection<int, TaskOccurrencePhoto> $photos
 * @property-read Collection<int, TaskOccurrenceStep> $occurrenceSteps
 * @property-read Collection<int, TaskOccurrenceMaterial> $materials
 *
 * @mixin Model
 */
class TaskOccurrence extends Model
{
    /** @use HasFactory<TaskOccurrenceFactory> */
    use HasFactory, HasUuids;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'pending',
    ];

    protected $fillable = [
        'household_id',
        'task_id',
        'due_date',
        'due_time',
        'original_due_date',
        'original_due_time',
        'status',
        'reschedule_scope',
        'assigned_member_id',
        'started_at',
        'paused_at',
        'completed_at',
        'completed_by_member_id',
        'real_duration_minutes',
        'result',
        'final_equipment_status',
        'measurements',
        'notes',
        'real_cost_minor',
        'currency',
        'paid_by_member_id',
        'economic_transaction_id',
        'legacy_source_type',
        'legacy_source_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'original_due_date' => 'date',
            'started_at' => 'datetime',
            'paused_at' => 'datetime',
            'completed_at' => 'datetime',
            'status' => TaskOccurrenceStatus::class,
            'reschedule_scope' => TaskRescheduleScope::class,
            'result' => TaskResult::class,
            'measurements' => 'array',
            'real_duration_minutes' => 'integer',
            'real_cost_minor' => 'integer',
        ];
    }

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
    public function assignedMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'assigned_member_id');
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function completedByMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'completed_by_member_id');
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function paidByMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'paid_by_member_id');
    }

    /** @return BelongsTo<EconomicTransaction, $this> */
    public function economicTransaction(): BelongsTo
    {
        return $this->belongsTo(EconomicTransaction::class, 'economic_transaction_id');
    }

    /** @return HasMany<TaskOccurrencePhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(TaskOccurrencePhoto::class, 'occurrence_id')->orderBy('sort_order');
    }

    /** @return HasMany<TaskOccurrenceStep, $this> */
    public function occurrenceSteps(): HasMany
    {
        return $this->hasMany(TaskOccurrenceStep::class, 'occurrence_id');
    }

    /** @return HasMany<TaskOccurrenceMaterial, $this> */
    public function materials(): HasMany
    {
        return $this->hasMany(TaskOccurrenceMaterial::class, 'occurrence_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForHousehold(Builder $query, string $householdId): Builder
    {
        return $query->where('household_id', $householdId);
    }
}
