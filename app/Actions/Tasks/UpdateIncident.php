<?php

namespace App\Actions\Tasks;

use App\Data\Tasks\IncidentData;
use App\Enums\IncidentStatus;
use App\Models\Household;
use App\Models\Incident;
use App\Models\IncidentStatusHistory;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Updates an incident's descriptive and operational fields and records a status
 * history entry when the operational status changes.
 */
final class UpdateIncident
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly UploadIncidentPhoto $photos,
    ) {}

    public function execute(Incident $incident, IncidentData $data, User $actor): Incident
    {
        $household = $this->guard->assertWrite($actor, $incident->household_id);
        $this->validate($household, $data);

        return DB::transaction(function () use ($incident, $data, $actor, $household): Incident {
            $incident->refresh();
            $previousOperational = $incident->operational_status;
            $member = $this->guard->member($actor, $household);

            $incident->update([
                'title' => $data->title,
                'description' => $data->description,
                'detected_on' => $data->detectedOn->toDateString(),
                'severity' => $data->severity,
                'operational_status' => $data->operationalStatus,
                'inventory_item_id' => $data->inventoryItemId,
                'location_id' => $data->locationId,
            ]);

            foreach ($data->photos as $photo) {
                $this->photos->execute($incident, $photo, $actor);
            }

            if ($previousOperational !== $data->operationalStatus) {
                IncidentStatusHistory::query()->create([
                    'incident_id' => $incident->id,
                    'operational_status' => $data->operationalStatus,
                    'status' => $incident->status ?? IncidentStatus::Open,
                    'note' => $data->historyNote,
                    'changed_by_member_id' => $member?->id,
                ]);
            }

            return $incident->refresh()->load(['photos', 'statusHistory', 'tasks', 'inventoryItem', 'location']);
        });
    }

    private function validate(Household $household, IncidentData $data): void
    {
        if ($data->title === '') {
            throw ValidationException::withMessages(['title' => 'The incident title is required.']);
        }
        if ($data->inventoryItemId !== null
            && ! InventoryItem::query()->where('household_id', $household->id)->whereKey($data->inventoryItemId)->exists()) {
            throw ValidationException::withMessages(['inventory_item_id' => 'The inventory item does not belong to this household.']);
        }
        if ($data->locationId !== null
            && ! InventoryLocation::query()->where('household_id', $household->id)->whereKey($data->locationId)->exists()) {
            throw ValidationException::withMessages(['location_id' => 'The location does not belong to this household.']);
        }
    }
}
