<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\CreateInventoryIncidentData;
use App\Enums\Inventory\InventoryIncidentStatus;
use App\Models\InventoryIncident;
use App\Models\InventoryItem;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;

/**
 * Registers an open incident on an inventory item, optionally linking an economy expense.
 */
final class CreateInventoryIncident
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly ResolveInventoryEconomyLink $economyLinks,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryItem $item, CreateInventoryIncidentData $data, User $actor): InventoryIncident
    {
        $household = $this->guard->assertWrite($actor, $item->household_id);

        $costMinor = $data->costMinor;
        $currency = $data->currency;
        if ($costMinor === null && $data->economyLink?->newExpense !== null) {
            $costMinor = $data->economyLink->newExpense->amountMinor;
            $currency ??= $data->economyLink->newExpense->currency;
        }

        return DB::transaction(function () use ($item, $data, $actor, $household, $costMinor, $currency): InventoryIncident {
            $transactionId = $this->economyLinks->execute(
                $household,
                $actor,
                $data->economyLink,
                $costMinor,
                $currency,
                $item->name.' — '.$data->title,
                $data->occurredAt,
            );

            $incident = InventoryIncident::query()->create([
                'inventory_item_id' => $item->id,
                'title' => $data->title,
                'occurred_at' => $data->occurredAt,
                'impact' => $data->impact,
                'description' => $data->description,
                'status' => InventoryIncidentStatus::Open,
                'cost_minor' => $costMinor,
                'currency' => $currency,
                'economic_transaction_id' => $transactionId,
                'reported_by' => $actor->id,
            ]);

            $this->activity->execute($household, $item, 'incident.created', $actor, __('inventory.activity.incident_created', [
                'item' => $item->name,
                'title' => $incident->title,
            ]), ['incident_id' => $incident->id, 'impact' => $data->impact->value]);

            return $incident->refresh()->load('item');
        });
    }
}
