<?php

namespace App\Models;

use App\Enums\Tasks\TaskCategory;
use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskMaintenanceType;
use App\Enums\Tasks\TaskPriority;
use Database\Factories\TaskTemplateItemFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Task blueprint item inside a household template.
 *
 * @property string $id
 * @property string $template_id
 * @property int $position
 * @property TaskKind $kind
 * @property string $title
 * @property string|null $description
 * @property TaskCategory|null $category
 * @property TaskPriority|null $priority
 * @property TaskMaintenanceType|null $maintenance_type
 * @property int|null $estimated_minutes
 * @property string|null $inventory_item_id
 * @property string|null $location_id
 * @property string|null $professional_contact_id
 * @property array<int, string>|null $steps
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TaskTemplate $template
 * @property-read InventoryItem|null $inventoryItem
 * @property-read InventoryLocation|null $location
 * @property-read Contact|null $professionalContact
 *
 * @mixin Model
 */
class TaskTemplateItem extends Model
{
    /** @use HasFactory<TaskTemplateItemFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'template_id',
        'position',
        'kind',
        'title',
        'description',
        'category',
        'priority',
        'maintenance_type',
        'estimated_minutes',
        'inventory_item_id',
        'location_id',
        'professional_contact_id',
        'steps',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'kind' => TaskKind::class,
            'category' => TaskCategory::class,
            'priority' => TaskPriority::class,
            'maintenance_type' => TaskMaintenanceType::class,
            'estimated_minutes' => 'integer',
            'steps' => 'array',
        ];
    }

    /** @return BelongsTo<TaskTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(TaskTemplate::class, 'template_id');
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
}
