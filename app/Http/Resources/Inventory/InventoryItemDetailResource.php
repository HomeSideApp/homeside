<?php

namespace App\Http\Resources\Inventory;

use App\Models\EconomicTransaction;
use App\Models\Incident;
use App\Models\InventoryItem;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Support\HouseholdAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/** @mixin InventoryItem */
final class InventoryItemDetailResource extends InventoryItemResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $item = $this->resource;
        $base = parent::toArray($request);

        $lots = ($item->relationLoaded('lots') ? $item->getRelation('lots') : $item->lots()->with('location')->get());
        $units = ($item->relationLoaded('units') ? $item->getRelation('units') : $item->units()->with(['location', 'item'])->get());
        foreach ($units as $unit) {
            if (! $unit->relationLoaded('item')) {
                $unit->setRelation('item', $item);
            }
        }
        $relations = $item->relationLoaded('itemRelations') ? $item->getRelation('itemRelations') : $item->itemRelations()->with('relatedItem.category')->get();
        $warranties = $item->relationLoaded('warranties') ? $item->getRelation('warranties') : $item->warranties()->with('document')->get();
        $tasks = $item->relationLoaded('tasks')
            ? $item->getRelation('tasks')
            : $item->tasks()->with(['assignedMember.user', 'occurrences'])->orderBy('due_date')->get();
        $incidents = $item->relationLoaded('taskIncidents')
            ? $item->getRelation('taskIncidents')
            : $item->taskIncidents()->with(['createdByMember.user', 'economicTransaction'])->orderByDesc('detected_on')->get();
        $loans = $item->relationLoaded('loans') ? $item->getRelation('loans') : $item->loans()->with('contact')->orderByDesc('loaned_at')->get();
        $rule = $item->relationLoaded('restockRule') ? $item->getRelation('restockRule') : $item->restockRule()->with('defaultShoppingList')->first();
        $documents = $item->relationLoaded('documents') ? $item->getRelation('documents') : $item->documents()->with('uploader')->get();
        $photos = $item->relationLoaded('photos') ? $item->getRelation('photos') : $item->photos()->with('uploader')->get();
        foreach ($photos as $photo) {
            if (! $photo->relationLoaded('item')) {
                $photo->setRelation('item', $item);
            }
        }
        foreach ($documents as $document) {
            if (! $document->relationLoaded('item')) {
                $document->setRelation('item', $item);
            }
        }
        $activity = $item->relationLoaded('activityLogs') ? $item->getRelation('activityLogs') : $item->activityLogs()->with('actor')->orderByDesc('created_at')->get();

        $purchaseMinor = (int) ($item->purchase_price_minor ?? 0);
        $installationMinor = (int) ($item->installation_cost_minor ?? 0);
        $maintenanceOccurrences = TaskOccurrence::query()
            ->where('household_id', $item->household_id)
            ->where('status', 'completed')
            ->whereHas('task', fn ($query) => $query->where('inventory_item_id', $item->id))
            ->get(['economic_transaction_id', 'real_cost_minor']);
        $maintenanceMinor = (int) $maintenanceOccurrences->sum('real_cost_minor');
        $incidentsMinor = (int) $incidents->sum('cost_minor');

        $writable = $request->user() !== null
            && app(HouseholdAccess::class)->allows($request->user(), $item->household_id, 'inventory', true);
        $readable = $request->user() !== null
            && app(HouseholdAccess::class)->allows($request->user(), $item->household_id, 'inventory');
        $canOpenTasks = $request->user() !== null
            && app(HouseholdAccess::class)->allows($request->user(), $item->household_id, 'tasks');

        return array_merge($base, [
            'description' => $item->description,
            'barcode' => $item->barcode,
            'manufacturer' => $item->manufacturer,
            'model' => $item->model,
            'serial_number' => $item->serial_number,
            'manufacturer_ref' => $item->manufacturer_ref,
            'manufactured_at' => $item->manufactured_at?->toDateString(),
            'manufacturer_url' => $item->manufacturer_url,
            'specs' => $this->normalizeSpecs($item->specs),
            'acquired_at' => $item->acquired_at?->toDateString(),
            'purchase_price_minor' => $item->purchase_price_minor,
            'currency' => $item->currency,
            'supplier' => $item->supplier,
            'acquisition_method' => $item->acquisition_method?->value,
            'condition_at_acquisition' => $item->condition_at_acquisition?->value,
            'economic_transaction_id' => $item->economic_transaction_id,
            'installed_at' => $item->installed_at?->toISOString(),
            'commissioned_at' => $item->commissioned_at?->toISOString(),
            'installer_name' => $item->installer_name,
            'installation_cost_minor' => $item->installation_cost_minor,
            'installation_economic_transaction_id' => $item->installation_economic_transaction_id,
            'notes' => $item->notes,
            'last_reviewed_at' => $item->last_reviewed_at?->toISOString(),
            'created_by' => $item->created_by,
            'replaced_by_item_id' => $item->replaced_by_item_id,
            'lots' => InventoryItemLocationResource::collection($lots)->resolve($request),
            'units' => InventoryItemUnitResource::collection($units)->resolve($request),
            'relations' => InventoryItemRelationResource::collection($relations)->resolve($request),
            'warranties' => InventoryWarrantyResource::collection($warranties)->resolve($request),
            'linked_tasks' => $tasks->map(fn (Task $task): array => [
                'id' => $task->id,
                'title' => $task->title,
                'kind' => $task->kind->value,
                'state' => $task->state->value,
                'priority' => $task->priority->value,
                'due_date' => $task->due_date?->toDateString(),
                'maintenance_type' => $task->maintenance_type?->value,
                'assigned_member_id' => $task->assigned_member_id,
                'assigned_member_name' => $task->assignedMember?->user?->name,
                'url' => $this->taskUrl($request, 'households.tasks.show', [
                    'household' => $item->household_id,
                    'task' => $task->id,
                ], 'households/'.$item->household_id.'/tasks/'.$task->id),
                'execution_url' => $this->taskUrl($request, 'households.tasks.executions.show', [
                    'household' => $item->household_id,
                    'task' => $task->id,
                ], 'households/'.$item->household_id.'/tasks/executions/'.$task->id),
            ])->values()->all(),
            'linked_incidents' => $incidents->map(fn (Incident $incident): array => [
                'id' => $incident->id,
                'number' => $incident->number,
                'display_number' => '#'.$incident->number,
                'title' => $incident->title,
                'severity' => $incident->severity->value,
                'operational_status' => $incident->operational_status->value,
                'status' => $incident->status->value,
                'detected_on' => $incident->detected_on->toDateString(),
                'url' => $this->taskUrl($request, 'households.tasks.incidents.show', [
                    'household' => $item->household_id,
                    'incident' => $incident->id,
                ], 'households/'.$item->household_id.'/tasks/incidents/'.$incident->id),
            ])->values()->all(),
            'tasks_links' => [
                'index' => $this->taskUrl($request, 'households.tasks.index', [
                    'household' => $item->household_id,
                    'inventory_item_id' => $item->id,
                ], 'households/'.$item->household_id.'/tasks'),
                'create' => $this->taskUrl($request, 'households.tasks.create', [
                    'household' => $item->household_id,
                    'inventory_item_id' => $item->id,
                ], 'households/'.$item->household_id.'/tasks/create'),
                'maintenance' => $this->taskUrl($request, 'households.tasks.maintenance.index', [
                    'household' => $item->household_id,
                    'inventory_item_id' => $item->id,
                ], 'households/'.$item->household_id.'/tasks/maintenance'),
                'incident' => $this->taskUrl($request, 'households.tasks.incidents.create', [
                    'household' => $item->household_id,
                    'inventory_item_id' => $item->id,
                ], 'households/'.$item->household_id.'/tasks/incidents/create'),
            ],
            'loans' => InventoryLoanResource::collection($loans)->resolve($request),
            'restock_rule' => $rule === null ? null : (new InventoryRestockRuleResource($rule))->resolve($request),
            'documents' => InventoryDocumentResource::collection($documents)->resolve($request),
            'photos' => InventoryItemPhotoResource::collection($photos)->resolve($request),
            'activity' => InventoryActivityResource::collection($activity)->resolve($request),
            'cost_totals' => [
                'purchase_minor' => $purchaseMinor,
                'installation_minor' => $installationMinor,
                'maintenance_minor' => $maintenanceMinor,
                'incidents_minor' => $incidentsMinor,
                'total_minor' => $purchaseMinor + $installationMinor + $maintenanceMinor + $incidentsMinor,
                'currency' => $item->currency,
            ],
            'total_cost_minor' => $purchaseMinor + $installationMinor + $maintenanceMinor + $incidentsMinor,
            'economic_links' => $this->economicLinks($item, $maintenanceOccurrences, $incidents),
            'permissions' => [
                'can_view' => $readable,
                'can_edit' => $writable,
                'can_move' => $writable && $item->isActive(),
                'can_archive' => $writable && $item->isActive(),
                'can_manage_loans' => $writable,
                'can_manage_documents' => $writable,
                'can_view_tasks' => $canOpenTasks,
                'can_create_tasks' => $request->user() !== null
                    && app(HouseholdAccess::class)->allows($request->user(), $item->household_id, 'tasks', true),
            ],
        ]);
    }

    /**
     * @param  Collection<int, TaskOccurrence>  $maintenanceOccurrences
     * @param  Collection<int, Incident>  $incidents
     * @return list<array<string, mixed>>
     */
    private function economicLinks(InventoryItem $item, Collection $maintenanceOccurrences, Collection $incidents): array
    {
        $links = [];
        $transactionIds = [];
        $refs = [];
        if ($item->economic_transaction_id !== null) {
            $transactionIds[] = $item->economic_transaction_id;
            $refs[] = ['role' => 'acquisition', 'transaction_id' => $item->economic_transaction_id, 'source_id' => null];
        }
        if ($item->installation_economic_transaction_id !== null) {
            $transactionIds[] = $item->installation_economic_transaction_id;
            $refs[] = ['role' => 'installation', 'transaction_id' => $item->installation_economic_transaction_id, 'source_id' => null];
        }
        foreach ($maintenanceOccurrences as $occurrence) {
            if ($occurrence->economic_transaction_id !== null) {
                $transactionIds[] = $occurrence->economic_transaction_id;
                $refs[] = ['role' => 'maintenance', 'transaction_id' => $occurrence->economic_transaction_id, 'source_id' => $occurrence->id];
            }
        }
        foreach ($incidents as $incident) {
            if ($incident->economic_transaction_id !== null) {
                $transactionIds[] = $incident->economic_transaction_id;
                $refs[] = ['role' => 'incident', 'transaction_id' => $incident->economic_transaction_id, 'source_id' => $incident->id];
            }
        }
        $uniqueIds = array_values(array_unique($transactionIds));
        $transactions = $uniqueIds === []
            ? collect()
            : EconomicTransaction::query()->whereIn('id', $uniqueIds)->get()->keyBy('id');
        foreach ($refs as $ref) {
            $transaction = $transactions->get($ref['transaction_id']);
            $links[] = array_merge($ref, [
                'title' => $transaction?->title,
                'amount_minor' => $transaction?->amount_minor,
                'currency' => $transaction?->currency,
                'occurred_at' => $transaction?->occurred_at?->toISOString(),
            ]);
        }

        return $links;
    }

    /**
     * @param  array<int|string, mixed>|null  $specs
     * @return list<array{label: string, value: string|null}>
     */
    private function normalizeSpecs(?array $specs): array
    {
        $result = [];
        foreach ($specs ?? [] as $key => $spec) {
            if (is_array($spec) && array_key_exists('label', $spec)) {
                $result[] = ['label' => (string) $spec['label'], 'value' => isset($spec['value']) ? (string) $spec['value'] : null];
            } elseif (is_string($key)) {
                $result[] = ['label' => $key, 'value' => $spec === null ? null : (string) $spec];
            }
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function taskUrl(Request $request, string $name, array $parameters, string $fallbackPath): string
    {
        $isApi = $request->routeIs('api.v1.*');
        $apiName = 'api.v1.'.$name;
        if ($isApi && Route::has($apiName)) {
            return route($apiName, $parameters);
        }
        if (Route::has($name)) {
            return route($name, $parameters);
        }

        return url(($isApi ? 'api/v1/' : '').ltrim($fallbackPath, '/'));
    }
}
