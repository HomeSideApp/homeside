<?php

namespace App\Actions\Tasks;

use App\Actions\Inventory\ResolveInventoryEconomyLink;
use App\Data\Tasks\ResolveIncidentData;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentStatusHistory;
use App\Models\User;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Explicitly resolves an incident. Completing a linked corrective task never
 * calls this action automatically.
 */
final class ResolveIncident
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly ResolveInventoryEconomyLink $economyLinks,
    ) {}

    public function execute(Incident $incident, ResolveIncidentData $data, User $actor): Incident
    {
        $household = $this->guard->assertWrite($actor, $incident->household_id);
        if ($incident->status === IncidentStatus::Resolved) {
            throw ValidationException::withMessages([
                'incident' => 'The incident is already resolved.',
            ]);
        }

        return DB::transaction(function () use ($incident, $data, $actor, $household): Incident {
            $incident->refresh();
            $member = $this->guard->member($actor, $household);
            $resolvedAt = $data->resolvedAt ?? Carbon::now();

            $costMinor = $data->costMinor ?? $incident->cost_minor;
            $currency = $data->currency ?? $incident->currency;
            if ($data->economyLink?->newExpense !== null) {
                $costMinor = $data->costMinor ?? $data->economyLink->newExpense->amountMinor;
                $currency = $data->currency ?? $data->economyLink->newExpense->currency ?? $currency;
            }

            $transactionId = $data->economyLink !== null
                ? $this->economyLinks->execute(
                    $household,
                    $actor,
                    $data->economyLink->toInventoryLink(),
                    $costMinor,
                    $currency,
                    $incident->title,
                    $resolvedAt,
                )
                : null;

            $operationalStatus = $data->operationalStatus ?? $incident->operational_status;

            $incident->update([
                'status' => IncidentStatus::Resolved,
                'resolved_at' => $resolvedAt,
                'resolved_by_member_id' => $member?->id,
                'resolution_notes' => $data->resolutionNotes,
                'operational_status' => $operationalStatus,
                'cost_minor' => $costMinor ?? $incident->cost_minor,
                'currency' => $currency ?? $incident->currency,
                'economic_transaction_id' => $transactionId ?? $incident->economic_transaction_id,
            ]);

            IncidentStatusHistory::query()->create([
                'incident_id' => $incident->id,
                'operational_status' => $operationalStatus,
                'status' => IncidentStatus::Resolved,
                'note' => $data->resolutionNotes,
                'changed_by_member_id' => $member?->id,
            ]);

            return $incident->refresh()->load(['photos', 'statusHistory', 'tasks', 'economicTransaction']);
        });
    }
}
