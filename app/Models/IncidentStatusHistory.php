<?php

namespace App\Models;

use App\Enums\IncidentOperationalStatus;
use App\Enums\IncidentStatus;
use Database\Factories\IncidentStatusHistoryFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Status change entry of an incident.
 *
 * @property string $id
 * @property string $incident_id
 * @property IncidentOperationalStatus|null $operational_status
 * @property IncidentStatus|null $status
 * @property string|null $note
 * @property string|null $changed_by_member_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Incident $incident
 * @property-read HouseholdMember|null $changedByMember
 *
 * @mixin Model
 */
class IncidentStatusHistory extends Model
{
    /** @use HasFactory<IncidentStatusHistoryFactory> */
    use HasFactory, HasUuids;

    protected $table = 'incident_status_history';

    protected $fillable = [
        'incident_id',
        'operational_status',
        'status',
        'note',
        'changed_by_member_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'operational_status' => IncidentOperationalStatus::class,
            'status' => IncidentStatus::class,
        ];
    }

    /** @return BelongsTo<Incident, $this> */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function changedByMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'changed_by_member_id');
    }
}
