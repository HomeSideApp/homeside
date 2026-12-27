<?php

namespace App\Models;

use App\Enums\Inventory\InventoryCategoryKind;
use Database\Factories\InventoryCategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Platform-level (global) inventory category shared by every household.
 *
 * @property string $id
 * @property string|null $translation_key
 * @property string $slug
 * @property string|null $name
 * @property string|null $icon
 * @property string|null $color
 * @property InventoryCategoryKind $kind
 * @property list<string>|null $suggested_blocks
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @mixin Model
 */
class InventoryCategory extends Model
{
    /** @use HasFactory<InventoryCategoryFactory> */
    use HasFactory, HasUuids;

    /** @var list<string> */
    public const array SUGGESTED_BLOCK_KEYS = [
        'technical',
        'acquisition',
        'warranties',
        'installation',
        'documents',
        'maintenance',
        'components',
        'consumables',
        'restock',
        'photos',
    ];

    protected $fillable = [
        'translation_key',
        'slug',
        'name',
        'icon',
        'color',
        'kind',
        'suggested_blocks',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => InventoryCategoryKind::class,
            'suggested_blocks' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /** @return HasMany<InventoryItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InventoryItem::class, 'category_id');
    }

    /**
     * Resolve the category display name in the given (or current) locale.
     */
    public function localizedName(?string $locale = null): string
    {
        if ($this->translation_key !== null && $this->translation_key !== '') {
            $translated = __('inventory.default_categories.'.$this->translation_key, [], $locale);
            if (is_string($translated) && $translated !== 'inventory.default_categories.'.$this->translation_key) {
                return $translated;
            }
        }

        return (string) ($this->name ?? '');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy('sort_order')
            ->orderByRaw('LOWER(COALESCE(name, translation_key))');
    }
}
