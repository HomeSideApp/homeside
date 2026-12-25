<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\InventoryLoanFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Loan of an inventory item (or part of its quantity) to a borrower.
 *
 * @property string $id
 * @property string $inventory_item_id
 * @property float $quantity
 * @property string|null $contact_id
 * @property string $borrower_name
 * @property Carbon $loaned_at
 * @property Carbon|null $expected_return_at
 * @property float $returned_quantity
 * @property Carbon|null $returned_at
 * @property string|null $notes
 * @property string|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read InventoryItem $item
 * @property-read Contact|null $contact
 * @property-read User|null $creator
 *
 * @mixin Model
 */
class InventoryLoan extends Model
{
    /** @use HasFactory<InventoryLoanFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'inventory_item_id',
        'quantity',
        'contact_id',
        'borrower_name',
        'loaned_at',
        'expected_return_at',
        'returned_quantity',
        'returned_at',
        'notes',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'returned_quantity' => 'float',
            'loaned_at' => 'datetime',
            'expected_return_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    /** @return BelongsTo<Contact, $this> */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function outstandingQuantity(): float
    {
        return max(0.0, round((float) $this->quantity - (float) $this->returned_quantity, 2));
    }

    public function isOverdue(?CarbonInterface $now = null): bool
    {
        if ($this->returned_at !== null || $this->expected_return_at === null) {
            return false;
        }

        return $this->expected_return_at->lessThan($now ?? now());
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('returned_at');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOverdue(Builder $query, ?CarbonInterface $now = null): Builder
    {
        return $query->whereNull('returned_at')
            ->whereNotNull('expected_return_at')
            ->where('expected_return_at', '<', $now ?? now());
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
