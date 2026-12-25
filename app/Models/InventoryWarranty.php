<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\InventoryWarrantyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Warranty record attached to an inventory item.
 *
 * @property string $id
 * @property string $inventory_item_id
 * @property string $name
 * @property string|null $provider
 * @property Carbon|null $starts_at
 * @property Carbon|null $expires_at
 * @property string|null $coverage_terms
 * @property int $reminder_days_before
 * @property bool $is_active
 * @property string|null $document_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read InventoryItem $item
 * @property-read InventoryDocument|null $document
 *
 * @mixin Model
 */
class InventoryWarranty extends Model
{
    /** @use HasFactory<InventoryWarrantyFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'inventory_item_id',
        'name',
        'provider',
        'starts_at',
        'expires_at',
        'coverage_terms',
        'reminder_days_before',
        'is_active',
        'document_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'expires_at' => 'date',
            'reminder_days_before' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    /** @return BelongsTo<InventoryDocument, $this> */
    public function document(): BelongsTo
    {
        return $this->belongsTo(InventoryDocument::class, 'document_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeExpiringWithin(Builder $query, int $days, ?CarbonInterface $now = null): Builder
    {
        $start = ($now ?? now())->toDateString();
        $end = ($now ?? now())->addDays($days)->toDateString();

        return $query->where('is_active', true)
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '>=', $start)
            ->whereDate('expires_at', '<=', $end);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeExpired(Builder $query, ?CarbonInterface $now = null): Builder
    {
        return $query->where('is_active', true)
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<', ($now ?? now())->toDateString());
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForHousehold(Builder $query, string $householdId): Builder
    {
        return $query->whereHas('item', fn (Builder $item): Builder => $item->where('household_id', $householdId));
    }
}
