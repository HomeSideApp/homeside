<?php

namespace App\Models;

use Database\Factories\TaskRotationMemberFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ordered member entry of a task rotation.
 *
 * @property string $id
 * @property string $task_rotation_id
 * @property string $household_member_id
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TaskRotation $rotation
 * @property-read HouseholdMember $member
 *
 * @mixin Model
 */
class TaskRotationMember extends Model
{
    /** @use HasFactory<TaskRotationMemberFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'task_rotation_id',
        'household_member_id',
        'position',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    /** @return BelongsTo<TaskRotation, $this> */
    public function rotation(): BelongsTo
    {
        return $this->belongsTo(TaskRotation::class, 'task_rotation_id');
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'household_member_id');
    }
}
