<?php

namespace App\Models;

use App\Enums\Inventory\InventoryAcquisitionMethod;
use App\Enums\Inventory\InventoryArchiveReason;
use App\Enums\Inventory\InventoryConditionAtAcquisition;
use App\Enums\Inventory\InventoryIncidentImpact;
use App\Enums\Inventory\InventoryIncidentStatus;
use App\Enums\Inventory\InventoryItemCondition;
use App\Enums\Inventory\InventoryItemLifecycleStatus;
use App\Enums\Inventory\InventoryOwnerType;
use App\Enums\Inventory\InventoryUnit;
use Database\Factories\InventoryItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Inventoried object, asset or consumable.
 *
 * @property string $id
 * @property string $household_id
 * @property string|null $category_id
 * @property string $name
 * @property string|null $description
 * @property string $code
 * @property string|null $barcode
 * @property float $quantity
 * @property InventoryUnit $unit
 * @property InventoryItemCondition $condition
 * @property InventoryItemLifecycleStatus $lifecycle_status
 * @property Carbon|null $archived_at
 * @property InventoryArchiveReason|null $archive_reason
 * @property string|null $replaced_by_item_id
 * @property InventoryOwnerType $owner_type
 * @property string|null $owner_member_id
 * @property array<int, string>|null $tags
 * @property string|null $manufacturer
 * @property string|null $model
 * @property string|null $serial_number
 * @property string|null $manufacturer_ref
 * @property Carbon|null $manufactured_at
 * @property string|null $manufacturer_url
 * @property array<string, mixed>|null $specs
 * @property Carbon|null $acquired_at
 * @property int|null $purchase_price_minor
 * @property string|null $currency
 * @property string|null $supplier
 * @property InventoryAcquisitionMethod|null $acquisition_method
 * @property InventoryConditionAtAcquisition|null $condition_at_acquisition
 * @property string|null $economic_transaction_id
 * @property Carbon|null $installed_at
 * @property Carbon|null $commissioned_at
 * @property string|null $installer_name
 * @property int|null $installation_cost_minor
 * @property string|null $installation_economic_transaction_id
 * @property string|null $notes
 * @property Carbon|null $last_reviewed_at
 * @property string|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Household $household
 * @property-read InventoryCategory|null $category
 * @property-read InventoryRestockRule|null $restockRule
 *
 * @mixin Model
 */
class InventoryItem extends Model
{
    /** @use HasFactory<InventoryItemFactory> */
    use HasFactory, HasUuids;

    /** @var array<string, mixed> */
    protected $attributes = [
        'quantity' => 0,
        'unit' => 'unit',
        'condition' => 'good',
        'lifecycle_status' => 'active',
        'owner_type' => 'household',
    ];

    protected $fillable = [
        'household_id',
        'category_id',
        'name',
        'description',
        'code',
        'barcode',
        'quantity',
        'unit',
        'condition',
        'lifecycle_status',
        'archived_at',
        'archive_reason',
        'replaced_by_item_id',
        'owner_type',
        'owner_member_id',
        'tags',
        'manufacturer',
        'model',
        'serial_number',
        'manufacturer_ref',
        'manufactured_at',
        'manufacturer_url',
        'specs',
        'acquired_at',
        'purchase_price_minor',
        'currency',
        'supplier',
        'acquisition_method',
        'condition_at_acquisition',
        'economic_transaction_id',
        'installed_at',
        'commissioned_at',
        'installer_name',
        'installation_cost_minor',
        'installation_economic_transaction_id',
        'notes',
        'last_reviewed_at',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit' => InventoryUnit::class,
            'condition' => InventoryItemCondition::class,
            'lifecycle_status' => InventoryItemLifecycleStatus::class,
            'archive_reason' => InventoryArchiveReason::class,
            'owner_type' => InventoryOwnerType::class,
            'acquisition_method' => InventoryAcquisitionMethod::class,
            'condition_at_acquisition' => InventoryConditionAtAcquisition::class,
            'quantity' => 'float',
            'purchase_price_minor' => 'integer',
            'installation_cost_minor' => 'integer',
            'tags' => 'array',
            'specs' => 'array',
            'manufactured_at' => 'date',
            'acquired_at' => 'date',
            'archived_at' => 'datetime',
            'installed_at' => 'datetime',
            'commissioned_at' => 'datetime',
            'last_reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /** @return BelongsTo<InventoryCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(InventoryCategory::class, 'category_id');
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function ownerMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'owner_member_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_by_item_id');
    }

    /** @return HasMany<InventoryItem, $this> */
    public function replacements(): HasMany
    {
        return $this->hasMany(self::class, 'replaced_by_item_id');
    }

    /** @return BelongsTo<EconomicTransaction, $this> */
    public function economicTransaction(): BelongsTo
    {
        return $this->belongsTo(EconomicTransaction::class, 'economic_transaction_id');
    }

    /** @return BelongsTo<EconomicTransaction, $this> */
    public function installationEconomicTransaction(): BelongsTo
    {
        return $this->belongsTo(EconomicTransaction::class, 'installation_economic_transaction_id');
    }

    /** @return HasMany<InventoryItemLocation, $this> */
    public function lots(): HasMany
    {
        return $this->hasMany(InventoryItemLocation::class, 'inventory_item_id');
    }

    /** @return BelongsToMany<InventoryLocation, $this> */
    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(InventoryLocation::class, 'inventory_item_locations', 'inventory_item_id', 'location_id')
            ->withPivot(['quantity', 'notes'])
            ->withTimestamps();
    }

    /** @return HasMany<InventoryItemUnit, $this> */
    public function units(): HasMany
    {
        return $this->hasMany(InventoryItemUnit::class, 'inventory_item_id');
    }

    /** @return HasMany<InventoryItemRelation, $this> */
    public function itemRelations(): HasMany
    {
        return $this->hasMany(InventoryItemRelation::class, 'inventory_item_id');
    }

    /** @return HasMany<InventoryWarranty, $this> */
    public function warranties(): HasMany
    {
        return $this->hasMany(InventoryWarranty::class, 'inventory_item_id');
    }

    /** @return HasMany<InventoryMaintenanceTask, $this> */
    public function maintenanceTasks(): HasMany
    {
        return $this->hasMany(InventoryMaintenanceTask::class, 'inventory_item_id');
    }

    /** @return HasMany<InventoryMaintenanceLog, $this> */
    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(InventoryMaintenanceLog::class, 'inventory_item_id');
    }

    /** @return HasMany<InventoryIncident, $this> */
    public function incidents(): HasMany
    {
        return $this->hasMany(InventoryIncident::class, 'inventory_item_id');
    }

    /** @return HasMany<InventoryLoan, $this> */
    public function loans(): HasMany
    {
        return $this->hasMany(InventoryLoan::class, 'inventory_item_id');
    }

    /** @return HasOne<InventoryRestockRule, $this> */
    public function restockRule(): HasOne
    {
        return $this->hasOne(InventoryRestockRule::class, 'inventory_item_id');
    }

    /** @return HasMany<InventoryDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(InventoryDocument::class, 'inventory_item_id');
    }

    /** @return HasMany<InventoryItemPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(InventoryItemPhoto::class, 'inventory_item_id')->orderBy('sort_order');
    }

    /** @return MorphMany<InventoryActivityLog, $this> */
    public function activityLogs(): MorphMany
    {
        return $this->morphMany(InventoryActivityLog::class, 'subject');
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
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('lifecycle_status', InventoryItemLifecycleStatus::Active);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('lifecycle_status', InventoryItemLifecycleStatus::Archived);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeInCategory(Builder $query, string $categoryId): Builder
    {
        return $query->where('category_id', $categoryId);
    }

    public function isActive(): bool
    {
        return $this->lifecycle_status === InventoryItemLifecycleStatus::Active;
    }

    public function isArchived(): bool
    {
        return $this->lifecycle_status === InventoryItemLifecycleStatus::Archived;
    }

    /**
     * Total stock counts bulk quantity plus every individualized unit.
     */
    public function totalStock(): float
    {
        $units = $this->relationLoaded('units')
            ? $this->units->count()
            : $this->units()->count();

        return round((float) $this->quantity + $units, 2);
    }

    /**
     * Effective condition accounts for open out-of-service incidents.
     */
    public function effectiveCondition(): InventoryItemCondition
    {
        $outOfService = $this->relationLoaded('incidents')
            ? $this->incidents->contains(
                fn (InventoryIncident $incident): bool => $incident->impact === InventoryIncidentImpact::OutOfService
                    && $incident->status === InventoryIncidentStatus::Open,
            )
            : $this->incidents()
                ->where('impact', InventoryIncidentImpact::OutOfService)
                ->where('status', InventoryIncidentStatus::Open)
                ->exists();

        return $outOfService ? InventoryItemCondition::OutOfService : $this->condition;
    }

    public function isLowStock(?float $stock = null): bool
    {
        $rule = $this->restockRule;

        if ($rule === null) {
            return false;
        }

        return $rule->triggersLowStock($stock ?? $this->totalStock());
    }

    /**
     * @return Collection<int, InventoryItemUnit>
     */
    public function activeUnits(): Collection
    {
        return $this->units()->get();
    }
}
