<?php

namespace App\Models;

use App\Enums\RecurrenceFrequency;
use App\Enums\Tasks\TaskCategory;
use Database\Factories\TaskTemplateFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Household-scoped routine template.
 *
 * @property string $id
 * @property string $household_id
 * @property string $name
 * @property string|null $description
 * @property TaskCategory|null $category
 * @property string|null $suggested_frequency
 * @property RecurrenceFrequency|null $recurrence_frequency
 * @property int|null $recurrence_interval
 * @property string|null $created_by_member_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Household $household
 * @property-read HouseholdMember|null $createdByMember
 * @property-read Collection<int, TaskTemplateItem> $items
 *
 * @mixin Model
 */
class TaskTemplate extends Model
{
    /** @use HasFactory<TaskTemplateFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'household_id',
        'name',
        'description',
        'category',
        'suggested_frequency',
        'recurrence_frequency',
        'recurrence_interval',
        'created_by_member_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => TaskCategory::class,
            'recurrence_frequency' => RecurrenceFrequency::class,
            'recurrence_interval' => 'integer',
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

    /** @return HasMany<TaskTemplateItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(TaskTemplateItem::class, 'template_id')->orderBy('position');
    }
}
