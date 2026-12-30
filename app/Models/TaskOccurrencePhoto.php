<?php

namespace App\Models;

use Database\Factories\TaskOccurrencePhotoFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Photo attached to a task occurrence.
 *
 * @property string $id
 * @property string $occurrence_id
 * @property string $disk
 * @property string $path
 * @property string|null $mime
 * @property int|null $size
 * @property string|null $original_filename
 * @property int $sort_order
 * @property string|null $uploaded_by_member_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TaskOccurrence $occurrence
 * @property-read HouseholdMember|null $uploadedByMember
 *
 * @mixin Model
 */
class TaskOccurrencePhoto extends Model
{
    /** @use HasFactory<TaskOccurrencePhotoFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'occurrence_id',
        'disk',
        'path',
        'mime',
        'size',
        'original_filename',
        'sort_order',
        'uploaded_by_member_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<TaskOccurrence, $this> */
    public function occurrence(): BelongsTo
    {
        return $this->belongsTo(TaskOccurrence::class, 'occurrence_id');
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function uploadedByMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'uploaded_by_member_id');
    }
}
