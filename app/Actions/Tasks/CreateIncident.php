<?php

namespace App\Actions\Tasks;

use App\Actions\Inventory\ResolveInventoryEconomyLink;
use App\Data\Tasks\IncidentData;
use App\Data\Tasks\TaskData;
use App\Enums\IncidentStatus;
use App\Models\Household;
use App\Models\Incident;
use App\Models\IncidentStatusHistory;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\Tasks\IncidentNumberGenerator;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates a household incident with photos, status history and an optional
 * pre-linked corrective task, all inside one transaction.
 */
final class CreateIncident
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly IncidentNumberGenerator $numbers,
        private readonly UploadIncidentPhoto $photos,
        private readonly CreateTask $createTask,
        private readonly ResolveInventoryEconomyLink $economyLinks,
    ) {}

    public function execute(Household|string $household, IncidentData $data, User $actor): Incident
    {
        $householdModel = $this->guard->assertWrite($actor, $household);
        $this->validate($householdModel, $data);

        return DB::transaction(function () use ($householdModel, $data, $actor): Incident {
            $member = $this->guard->member($actor, $householdModel);
            $number = $this->numbers->next($householdModel);

            $transactionId = $data->economyLink !== null
                ? $this->economyLinks->execute(
                    $householdModel,
                    $actor,
                    $data->economyLink->toInventoryLink(),
                    $data->costMinor,
                    $data->currency,
                    $data->title,
                    $data->detectedOn,
                )
                : null;
            $costMinor = $data->costMinor ?? $data->economyLink?->newExpense?->amountMinor;
            $currency = $data->currency ?? $data->economyLink?->newExpense?->currency;

            $incident = Incident::query()->create([
                'household_id' => $householdModel->id,
                'number' => $number,
                'title' => $data->title,
                'description' => $data->description,
                'detected_on' => $data->detectedOn->toDateString(),
                'severity' => $data->severity,
                'operational_status' => $data->operationalStatus,
                'status' => IncidentStatus::Open,
                'inventory_item_id' => $data->inventoryItemId,
                'location_id' => $data->locationId,
                'created_by_member_id' => $member?->id,
                'cost_minor' => $costMinor,
                'currency' => $currency,
                'economic_transaction_id' => $transactionId,
            ]);

            foreach ($data->photos as $index => $photo) {
                $this->photos->execute($incident, $photo, $actor, $index);
            }

            IncidentStatusHistory::query()->create([
                'incident_id' => $incident->id,
                'operational_status' => $data->operationalStatus,
                'status' => IncidentStatus::Open,
                'note' => $data->historyNote,
                'changed_by_member_id' => $member?->id,
            ]);

            if ($data->createCorrectiveTask) {
                $correctivePayload = array_merge([
                    'kind' => 'maintenance',
                    'category' => 'maintenance',
                    'maintenance_type' => 'corrective',
                    'priority' => 'normal',
                    'title' => $data->title,
                    'due_date' => $data->detectedOn->toDateString(),
                    'inventory_item_id' => $data->inventoryItemId,
                    'location_id' => $data->locationId,
                    'incident_id' => $incident->id,
                ], $data->correctiveTask ?? []);

                $task = $this->createTask->execute(
                    $householdModel,
                    TaskData::fromArray($correctivePayload),
                    $actor,
                );
                $incident->tasks()->syncWithoutDetaching([$task->id]);
                if ($task->incident_id === null) {
                    $task->update(['incident_id' => $incident->id]);
                }
            }

            return $incident->refresh()->load([
                'photos',
                'statusHistory',
                'tasks',
                'inventoryItem',
                'location',
                'createdByMember',
                'economicTransaction',
            ]);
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
