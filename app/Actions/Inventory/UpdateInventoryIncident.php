<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\UpdateInventoryIncidentData;
use App\Models\InventoryIncident;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;

/**
 * Updates the descriptive fields of an incident.
 */
final class UpdateInventoryIncident
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly ResolveInventoryEconomyLink $economyLinks,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryIncident $incident, UpdateInventoryIncidentData $data, User $actor): InventoryIncident
    {
        $item = $incident->item;
        $household = $this->guard->assertWrite($actor, $item->household_id);

        $costMinor = $data->costMinor ?? $incident->cost_minor;
        $currency = $data->currency ?? $incident->currency;
        if ($data->costMinor === null && $data->economyLink?->newExpense !== null) {
            $costMinor = $data->economyLink->newExpense->amountMinor;
            $currency = $data->currency ?? $data->economyLink->newExpense->currency ?? $currency;
        }

        return DB::transaction(function () use ($incident, $item, $data, $actor, $household, $costMinor, $currency): InventoryIncident {
            $transactionId = $this->economyLinks->execute(
                $household,
                $actor,
                $data->economyLink,
                $costMinor,
                $currency,
                $item->name.' — '.$data->title,
                $data->occurredAt,
            );

            $incident->update([
                'title' => $data->title,
                'occurred_at' => $data->occurredAt,
                'impact' => $data->impact,
                'description' => $data->description,
                'cost_minor' => $costMinor,
                'currency' => $currency,
                'economic_transaction_id' => $transactionId ?? $incident->economic_transaction_id,
            ]);

            $this->activity->execute($household, $item, 'incident.updated', $actor, __('inventory.activity.incident_updated', [
                'item' => $item->name,
                'title' => $incident->title,
            ]), ['incident_id' => $incident->id]);

            return $incident->refresh()->load('item');
        });
    }
}
