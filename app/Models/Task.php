<?php

namespace App\Models;

use App\Enums\RecurrenceFrequency;
use App\Enums\Tasks\TaskCategory;
use App\Enums\Tasks\TaskExecutionMode;
use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskMaintenanceType;
use App\Enums\Tasks\TaskPriority;
use App\Enums\Tasks\TaskRecurrenceMode;
use App\Enums\Tasks\TaskRoutineMode;
use App\Enums\Tasks\TaskState;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Household task, routine or maintenance intervention.
 *
 * @property string $id
 * @property string $household_id
 * @property TaskKind $kind
 * @property TaskRoutineMode|null $routine_mode
 * @property string $title
 * @property string|null $description
 * @property TaskCategory|null $category
 * @property TaskPriority $priority
 * @property TaskState $state
 * @property Carbon|null $due_date
 * @property string|null $due_time
 * @property string|null $assigned_member_id
 * @property int|null $estimated_minutes
 * @property TaskExecutionMode $execution_mode
 * @property TaskRecurrenceMode|null $recurrence_mode
 * @property RecurrenceFrequency|null $recurrence_frequency
 * @property int|null $recurrence_interval
 * @property Carbon|null $recurrence_starts_at
 * @property array<int, int>|null $recurrence_weekdays
 * @property Carbon|null $recurrence_ends_at
 * @property Carbon|null $recurrence_next_at
 * @property string|null $inventory_item_id
 * @property string|null $location_id
 * @property TaskMaintenanceType|null $maintenance_type
 * @property string|null $expected_measurement_label
 * @property string|null $expected_measurement_value
 * @property string|null $expected_measurement_unit
 * @property bool $measurement_mandatory
 * @property string|null $incident_id
 * @property string|null $professional_contact_id
 * @property Carbon|null $appointment_at
 * @property int|null $budget_minor
 * @property int|null $material_cost_minor
 * @property string|null $currency
 * @property string|null $economic_transaction_id
 * @property string|null $template_id
 * @property Carbon|null $paused_at
 * @property Carbon|null $archived_at
 * @property Carbon|null $completed_at
 * @property string|null $created_by_member_id
 * @property string|null $legacy_source_type
 * @property string|null $legacy_source_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Household $household
 * @property-read HouseholdMember|null $assignedMember
 * @property-read HouseholdMember|null $createdByMember
 * @property-read Incident|null $incident
 * @property-read InventoryItem|null $inventoryItem
 * @property-read InventoryLocation|null $location
 * @property-read Contact|null $professionalContact
 * @property-read EconomicTransaction|null $economicTransaction
 * @property-read TaskTemplate|null $template
 * @property-read TaskRotation|null $rotation
 * @property-read Collection<int, TaskChecklistStep> $checklistSteps
 * @property-read Collection<int, TaskMaterial> $materials
 * @property-read Collection<int, TaskOccurrence> $occurrences
 * @property-read Collection<int, TaskDocument> $documents
 * @property-read Collection<int, TaskReminderRule> $reminderRules
 * @property-read Collection<int, TaskComment> $comments
 * @property-read Collection<int, Incident> $incidents
 *
 * @mixin Model
 */
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory, HasUuids;

    /** @var array<string, mixed> */
    protected $attributes = [
        'kind' => 'task',
        'priority' => 'normal',
        'state' => 'pending',
        'execution_mode' => 'sequential',
        'measurement_mandatory' => false,
    ];

    protected $fillable = [
        'household_id',
        'kind',
        'routine_mode',
        'title',
        'description',
        'category',
        'priority',
        'state',
        'due_date',
        'due_time',
        'assigned_member_id',
        'estimated_minutes',
        'execution_mode',
        'recurrence_mode',
        'recurrence_frequency',
        'recurrence_interval',
        'recurrence_starts_at',
        'recurrence_weekdays',
        'recurrence_ends_at',
        'recurrence_next_at',
        'inventory_item_id',
        'location_id',
        'maintenance_type',
        'expected_measurement_label',
        'expected_measurement_value',
        'expected_measurement_unit',
        'measurement_mandatory',
        'incident_id',
        'professional_contact_id',
        'appointment_at',
        'budget_minor',
        'material_cost_minor',
        'currency',
        'economic_transaction_id',
        'template_id',
        'paused_at',
        'archived_at',
        'completed_at',
        'created_by_member_id',
        'legacy_source_type',
        'legacy_source_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => TaskKind::class,
            'routine_mode' => TaskRoutineMode::class,
            'category' => TaskCategory::class,
            'priority' => TaskPriority::class,
            'state' => TaskState::class,
            'execution_mode' => TaskExecutionMode::class,
            'recurrence_mode' => TaskRecurrenceMode::class,
            'recurrence_frequency' => RecurrenceFrequency::class,
            'maintenance_type' => TaskMaintenanceType::class,
            'due_date' => 'date',
            'recurrence_starts_at' => 'date',
            'recurrence_ends_at' => 'date',
            'recurrence_next_at' => 'datetime',
            'appointment_at' => 'datetime',
            'paused_at' => 'datetime',
            'archived_at' => 'datetime',
            'completed_at' => 'datetime',
            'recurrence_weekdays' => 'array',
            'estimated_minutes' => 'integer',
            'recurrence_interval' => 'integer',
            'budget_minor' => 'integer',
            'material_cost_minor' => 'integer',
            'measurement_mandatory' => 'boolean',
        ];
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function assignedMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'assigned_member_id');
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function createdByMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'created_by_member_id');
    }

    /** @return BelongsTo<Incident, $this> */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class, 'incident_id');
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    /** @return BelongsTo<InventoryLocation, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'location_id');
    }

    /** @return BelongsTo<Contact, $this> */
    public function professionalContact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'professional_contact_id');
    }

    /** @return BelongsTo<EconomicTransaction, $this> */
    public function economicTransaction(): BelongsTo
    {
        return $this->belongsTo(EconomicTransaction::class, 'economic_transaction_id');
    }

    /** @return BelongsTo<TaskTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(TaskTemplate::class, 'template_id');
    }

    /** @return HasOne<TaskRotation, $this> */
    public function rotation(): HasOne
    {
        return $this->hasOne(TaskRotation::class);
    }

    /** @return HasMany<TaskChecklistStep, $this> */
    public function checklistSteps(): HasMany
    {
        return $this->hasMany(TaskChecklistStep::class)->orderBy('position');
    }

    /** @return HasMany<TaskMaterial, $this> */
    public function materials(): HasMany
    {
        return $this->hasMany(TaskMaterial::class)->orderBy('position');
    }

    /** @return HasMany<TaskOccurrence, $this> */
    public function occurrences(): HasMany
    {
        return $this->hasMany(TaskOccurrence::class);
    }

    /** @return HasMany<TaskDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(TaskDocument::class);
    }

    /** @return HasMany<TaskReminderRule, $this> */
    public function reminderRules(): HasMany
    {
        return $this->hasMany(TaskReminderRule::class);
    }

    /** @return HasMany<TaskComment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class)->orderBy('created_at');
    }

    /** @return BelongsToMany<Incident, $this> */
    public function incidents(): BelongsToMany
    {
        return $this->belongsToMany(Incident::class, 'incident_task')->withTimestamps();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForHousehold(Builder $query, string $householdId): Builder
    {
        return $query->where('household_id', $householdId);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOfKind(Builder $query, TaskKind $kind): Builder
    {
        return $query->where('kind', $kind);
    }
}
