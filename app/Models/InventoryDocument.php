<?php

namespace App\Models;

use App\Enums\Inventory\InventoryDocumentKind;
use Database\Factories\InventoryDocumentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Document (invoice, manual, certificate...) attached to an inventory item.
 *
 * @property string $id
 * @property string $inventory_item_id
 * @property InventoryDocumentKind $kind
 * @property string|null $title
 * @property string $disk
 * @property string $path
 * @property string|null $mime
 * @property int|null $size
 * @property string|null $uploaded_by
 * @property string|null $linked_document_type
 * @property string|null $linked_document_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read InventoryItem $item
 *
 * @mixin Model
 */
class InventoryDocument extends Model
{
    /** @use HasFactory<InventoryDocumentFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'inventory_item_id',
        'kind',
        'title',
        'disk',
        'path',
        'mime',
        'size',
        'uploaded_by',
        'linked_document_type',
        'linked_document_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => InventoryDocumentKind::class,
            'size' => 'integer',
        ];
    }

    /** @return BelongsTo<InventoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** @return MorphTo<Model, $this> */
    public function linkedDocument(): MorphTo
    {
        return $this->morphTo('linkedDocument', 'linked_document_type', 'linked_document_id');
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
