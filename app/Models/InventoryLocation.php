<?php

namespace App\Models;

use App\Enums\Inventory\InventoryLocationType;
use Database\Factories\InventoryLocationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Hierarchical storage location inside a household.
 *
 * @property string $id
 * @property string $household_id
 * @property string|null $parent_id
 * @property string $name
 * @property InventoryLocationType $type
 * @property string|null $custom_type
 * @property string|null $path
 * @property int $depth
 * @property string|null $description
 * @property int|null $capacity_slots
 * @property string|null $photo_path
 * @property array<int, string>|null $tags
 * @property string $qr_code
 * @property int $sort_order
 * @property Carbon|null $last_reviewed_at
 * @property string|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Household $household
 * @property-read InventoryLocation|null $parent
 *
 * @mixin Model
 */
class InventoryLocation extends Model
{
    /** @use HasFactory<InventoryLocationFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'household_id',
        'parent_id',
        'name',
        'type',
        'custom_type',
        'path',
        'depth',
        'description',
        'capacity_slots',
        'photo_path',
        'tags',
        'qr_code',
        'sort_order',
        'last_reviewed_at',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => InventoryLocationType::class,
            'depth' => 'integer',
            'capacity_slots' => 'integer',
            'tags' => 'array',
            'sort_order' => 'integer',
            'last_reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /** @return BelongsTo<InventoryLocation, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<InventoryLocation, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<InventoryItemLocation, $this> */
    public function lots(): HasMany
    {
        return $this->hasMany(InventoryItemLocation::class, 'location_id');
    }

    /** @return HasMany<InventoryItemUnit, $this> */
    public function units(): HasMany
    {
        return $this->hasMany(InventoryItemUnit::class, 'location_id');
    }

    /** @return BelongsToMany<InventoryItem, $this> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(InventoryItem::class, 'inventory_item_locations', 'location_id', 'inventory_item_id')
            ->withPivot(['quantity', 'notes'])
            ->withTimestamps();
    }

    /** @return HasMany<Task, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'location_id');
    }

    /** @return HasMany<Incident, $this> */
    public function taskIncidents(): HasMany
    {
        return $this->hasMany(Incident::class, 'location_id');
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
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
    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOfType(Builder $query, InventoryLocationType $type): Builder
    {
        return $query->where('type', $type);
    }
}
