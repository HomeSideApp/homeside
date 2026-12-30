<?php

namespace App\Models;

use Database\Factories\IncidentPhotoFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Photo attached to an incident.
 *
 * @property string $id
 * @property string $incident_id
 * @property string $disk
 * @property string $path
 * @property string|null $mime
 * @property int|null $size
 * @property string|null $original_filename
 * @property int $sort_order
 * @property string|null $uploaded_by_member_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Incident $incident
 * @property-read HouseholdMember|null $uploadedByMember
 *
 * @mixin Model
 */
class IncidentPhoto extends Model
{
    /** @use HasFactory<IncidentPhotoFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'incident_id',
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

    /** @return BelongsTo<Incident, $this> */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function uploadedByMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'uploaded_by_member_id');
    }
}
