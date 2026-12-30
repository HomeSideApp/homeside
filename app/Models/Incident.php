<?php

namespace App\Models;

use App\Enums\IncidentOperationalStatus;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use Database\Factories\IncidentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Household incident or breakdown.
 *
 * @property string $id
 * @property string $household_id
 * @property string $number
 * @property string $title
 * @property string|null $description
 * @property Carbon $detected_on
 * @property IncidentSeverity $severity
 * @property IncidentOperationalStatus $operational_status
 * @property IncidentStatus $status
 * @property Carbon|null $resolved_at
 * @property string|null $resolved_by_member_id
 * @property string|null $resolution_notes
 * @property int|null $cost_minor
 * @property string|null $currency
 * @property string|null $economic_transaction_id
 * @property string|null $inventory_item_id
 * @property string|null $location_id
 * @property string|null $created_by_member_id
 * @property string|null $legacy_source_type
 * @property string|null $legacy_source_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Household $household
 * @property-read User|null $creator
 * @property-read HouseholdMember|null $createdByMember
 * @property-read HouseholdMember|null $resolvedByMember
 * @property-read InventoryItem|null $inventoryItem
 * @property-read InventoryLocation|null $location
 * @property-read EconomicTransaction|null $economicTransaction
 * @property-read Collection<int, IncidentPhoto> $photos
 * @property-read Collection<int, IncidentStatusHistory> $statusHistory
 * @property-read Collection<int, TaskComment> $comments
 * @property-read Collection<int, Task> $tasks
 *
 * @mixin Model
 */
class Incident extends Model
{
    /** @use HasFactory<IncidentFactory> */
    use HasFactory, HasUuids;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'open',
    ];

    protected $fillable = [
        'household_id',
        'number',
        'title',
        'description',
        'detected_on',
        'severity',
        'operational_status',
        'status',
        'resolved_at',
        'resolved_by_member_id',
        'resolution_notes',
        'cost_minor',
        'currency',
        'economic_transaction_id',
        'inventory_item_id',
        'location_id',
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
            'detected_on' => 'date',
            'resolved_at' => 'datetime',
            'severity' => IncidentSeverity::class,
            'operational_status' => IncidentOperationalStatus::class,
            'status' => IncidentStatus::class,
            'cost_minor' => 'integer',
        ];
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function createdByMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'created_by_member_id');
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function resolvedByMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'resolved_by_member_id');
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

    /** @return BelongsTo<EconomicTransaction, $this> */
    public function economicTransaction(): BelongsTo
    {
        return $this->belongsTo(EconomicTransaction::class, 'economic_transaction_id');
    }

    /** @return HasMany<IncidentPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(IncidentPhoto::class)->orderBy('sort_order');
    }

    /** @return HasMany<IncidentStatusHistory, $this> */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(IncidentStatusHistory::class)->orderBy('created_at');
    }

    /** @return HasMany<TaskComment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class)->orderBy('created_at');
    }

    /** @return BelongsToMany<Task, $this> */
    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'incident_task')->withTimestamps();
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
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', IncidentStatus::Open);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeResolved(Builder $query): Builder
    {
        return $query->where('status', IncidentStatus::Resolved);
    }
}
