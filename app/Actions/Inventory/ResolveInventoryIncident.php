<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\ResolveInventoryIncidentData;
use App\Enums\Inventory\InventoryIncidentStatus;
use App\Models\InventoryIncident;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Resolves an open incident with optional resolution cost and economic link.
 */
final class ResolveInventoryIncident
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly ResolveInventoryEconomyLink $economyLinks,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryIncident $incident, ResolveInventoryIncidentData $data, User $actor): InventoryIncident
    {
        $item = $incident->item;
        $household = $this->guard->assertWrite($actor, $item->household_id);

        if ($incident->status === InventoryIncidentStatus::Resolved) {
            throw ValidationException::withMessages([
                'incident' => __('inventory.validation.incident_already_resolved'),
            ]);
        }

        $costMinor = $data->costMinor ?? $incident->cost_minor;
        $currency = $data->currency ?? $incident->currency;
        if ($data->costMinor === null && $data->economyLink?->newExpense !== null) {
            $costMinor = $data->economyLink->newExpense->amountMinor;
            $currency = $data->currency ?? $data->economyLink->newExpense->currency ?? $currency;
        }

        $resolvedAt = $data->resolvedAt ?? now();

        return DB::transaction(function () use ($incident, $item, $data, $actor, $household, $costMinor, $currency, $resolvedAt): InventoryIncident {
            $transactionId = $this->economyLinks->execute(
                $household,
                $actor,
                $data->economyLink,
                $costMinor,
                $currency,
                $item->name.' — '.$incident->title,
                $resolvedAt,
            );

            $incident->update([
                'status' => InventoryIncidentStatus::Resolved,
                'resolved_at' => $resolvedAt,
                'resolution_notes' => $data->resolutionNotes,
                'cost_minor' => $costMinor,
                'currency' => $currency,
                'economic_transaction_id' => $transactionId ?? $incident->economic_transaction_id,
            ]);

            $this->activity->execute($household, $item, 'incident.resolved', $actor, __('inventory.activity.incident_resolved', [
                'item' => $item->name,
                'title' => $incident->title,
            ]), ['incident_id' => $incident->id, 'cost_minor' => $costMinor]);

            return $incident->refresh()->load('item');
        });
    }
}
