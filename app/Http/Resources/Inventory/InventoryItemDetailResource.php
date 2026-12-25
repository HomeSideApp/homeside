<?php

namespace App\Http\Resources\Inventory;

use App\Models\EconomicTransaction;
use App\Models\InventoryItem;
use App\Support\HouseholdAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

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
        $tasks = $item->relationLoaded('maintenanceTasks') ? $item->getRelation('maintenanceTasks') : $item->maintenanceTasks()->with('responsibleMember.user')->get();
        $logs = $item->relationLoaded('maintenanceLogs') ? $item->getRelation('maintenanceLogs') : $item->maintenanceLogs()->with(['task', 'completedByUser', 'economicTransaction'])->orderByDesc('completed_at')->get();
        $incidents = $item->relationLoaded('incidents') ? $item->getRelation('incidents') : $item->incidents()->with(['reporter', 'economicTransaction'])->orderByDesc('occurred_at')->get();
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
        $maintenanceMinor = (int) $item->maintenanceLogs()->sum('cost_minor');
        $incidentsMinor = (int) $item->incidents()->sum('cost_minor');

        $writable = $request->user() !== null
            && app(HouseholdAccess::class)->allows($request->user(), $item->household_id, 'inventory', true);
        $readable = $request->user() !== null
            && app(HouseholdAccess::class)->allows($request->user(), $item->household_id, 'inventory');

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
            'maintenance_tasks' => InventoryMaintenanceTaskResource::collection($tasks)->resolve($request),
            'maintenance_logs' => InventoryMaintenanceLogResource::collection($logs)->resolve($request),
            'incidents' => InventoryIncidentResource::collection($incidents)->resolve($request),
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
            'economic_links' => $this->economicLinks($item, $logs, $incidents),
            'permissions' => [
                'can_view' => $readable,
                'can_edit' => $writable,
                'can_move' => $writable && $item->isActive(),
                'can_archive' => $writable && $item->isActive(),
                'can_manage_loans' => $writable,
                'can_manage_documents' => $writable,
                'can_manage_maintenance' => $writable,
            ],
        ]);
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
     * @param  Collection<int, mixed>  $logs
     * @param  Collection<int, mixed>  $incidents
     * @return list<array<string, mixed>>
     */
    private function economicLinks(InventoryItem $item, $logs, $incidents): array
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
        foreach ($logs as $log) {
            if ($log->economic_transaction_id !== null) {
                $transactionIds[] = $log->economic_transaction_id;
                $refs[] = ['role' => 'maintenance', 'transaction_id' => $log->economic_transaction_id, 'source_id' => $log->id];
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
}
