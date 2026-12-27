<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\InventoryItemData;
use App\Data\Inventory\InventoryItemDetailsData;
use App\Enums\Inventory\InventoryItemLifecycleStatus;
use App\Enums\Inventory\InventoryOwnerType;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryItemLocation;
use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\Inventory\InventoryCodeGenerator;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates an inventory item, generating its household code and initial bulk lot,
 * and optionally creates all nested detail blocks in the same transaction.
 */
final class CreateInventoryItem
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly InventoryCodeGenerator $codes,
        private readonly ResolveInventoryEconomyLink $economyLinks,
        private readonly EvaluateInventoryLowStock $lowStock,
        private readonly LogInventoryActivity $activity,
        private readonly CreateInventoryWarranty $warranties,
        private readonly CreateInventoryMaintenanceTask $maintenanceTasks,
        private readonly UpdateRestockRule $restockRules,
        private readonly CreateInventoryRelation $relations,
        private readonly LinkInventoryDocument $linkDocuments,
        private readonly UploadInventoryDocument $uploadDocuments,
        private readonly UploadInventoryItemPhoto $uploadPhotos,
    ) {}

    public function execute(
        Household|string $household,
        InventoryItemData $data,
        User $actor,
        ?InventoryItemDetailsData $details = null,
    ): InventoryItem {
        $householdModel = $this->guard->assertWrite($actor, $household);
        $this->validateReferences($householdModel, $data);

        $quantity = round($data->quantity ?? 1.0, 2);
        if ($quantity < 0) {
            throw ValidationException::withMessages([
                'quantity' => __('inventory.validation.quantity_must_be_non_negative'),
            ]);
        }

        return DB::transaction(function () use ($householdModel, $data, $actor, $quantity, $details): InventoryItem {
            $acquisitionTransactionId = $this->economyLinks->execute(
                $householdModel,
                $actor,
                $data->acquisitionLink,
                $data->purchasePriceMinor,
                $data->currency,
                $data->name.' — '.__('inventory.activity.acquisition_title'),
                $data->acquiredAt,
            );
            $installationTransactionId = $this->economyLinks->execute(
                $householdModel,
                $actor,
                $data->installationLink,
                $data->installationCostMinor,
                $data->currency,
                $data->name.' — '.__('inventory.activity.installation_title'),
                $data->installedAt ?? $data->commissionedAt,
            );

            $item = InventoryItem::query()->create([
                'household_id' => $householdModel->id,
                'category_id' => $data->categoryId,
                'name' => $data->name,
                'description' => $data->description,
                'code' => $this->codes->nextItemCode($householdModel),
                'barcode' => $data->barcode,
                'quantity' => $quantity,
                'unit' => $data->unit,
                'condition' => $data->condition,
                'lifecycle_status' => InventoryItemLifecycleStatus::Active,
                'owner_type' => $data->ownerType,
                'owner_member_id' => $data->ownerType === InventoryOwnerType::Member ? $data->ownerMemberId : null,
                'tags' => $data->tags,
                'manufacturer' => $data->manufacturer,
                'model' => $data->model,
                'serial_number' => $data->serialNumber,
                'manufacturer_ref' => $data->manufacturerRef,
                'manufactured_at' => $data->manufacturedAt,
                'manufacturer_url' => $data->manufacturerUrl,
                'specs' => $data->specs,
                'acquired_at' => $data->acquiredAt,
                'purchase_price_minor' => $data->purchasePriceMinor,
                'currency' => $data->currency,
                'supplier' => $data->supplier,
                'acquisition_method' => $data->acquisitionMethod,
                'condition_at_acquisition' => $data->conditionAtAcquisition,
                'economic_transaction_id' => $acquisitionTransactionId ?? $data->economicTransactionId,
                'installed_at' => $data->installedAt,
                'commissioned_at' => $data->commissionedAt,
                'installer_name' => $data->installerName,
                'installation_cost_minor' => $data->installationCostMinor,
                'installation_economic_transaction_id' => $installationTransactionId ?? $data->installationEconomicTransactionId,
                'notes' => $data->notes,
                'last_reviewed_at' => $data->lastReviewedAt,
                'created_by' => $actor->id,
            ]);

            if ($data->locationId !== null && $quantity > 0) {
                InventoryItemLocation::query()->create([
                    'inventory_item_id' => $item->id,
                    'location_id' => $data->locationId,
                    'quantity' => $quantity,
                ]);
            }

            $this->activity->execute($householdModel, $item, 'item.created', $actor, __('inventory.activity.item_created', ['item' => $item->name]));

            if ($details !== null && ! $details->isEmpty()) {
                $this->createDetails($item, $details, $actor);
            }

            $this->lowStock->execute($item, $actor, false, $quantity);

            return $item->refresh()->load([
                'category',
                'lots.location',
                'units.location',
                'photos.uploader',
                'loans.contact',
                'incidents.reporter',
                'incidents.economicTransaction',
                'warranties.document',
                'maintenanceTasks.responsibleMember.user',
                'maintenanceLogs.task',
                'maintenanceLogs.completedByUser',
                'maintenanceLogs.economicTransaction',
                'restockRule.defaultShoppingList',
                'itemRelations.relatedItem.category',
                'documents.uploader',
                'activityLogs.actor',
                'ownerMember.user',
            ]);
        });
    }

    private function createDetails(InventoryItem $item, InventoryItemDetailsData $details, User $actor): void
    {
        foreach ($details->warranties as $index => $warranty) {
            $this->runNested('warranties.'.$index, fn () => $this->warranties->execute($item, $warranty, $actor));
        }

        foreach ($details->maintenanceTasks as $index => $task) {
            $this->runNested('maintenance_tasks.'.$index, fn () => $this->maintenanceTasks->execute($item, $task, $actor));
        }

        if ($details->restockRule !== null) {
            $this->runNested('restock_rule', fn () => $this->restockRules->execute($item, $details->restockRule, $actor));
        }

        foreach ($details->relations as $index => $relation) {
            $this->runNested('relations.'.$index, fn () => $this->relations->execute($item, $relation, $actor));
        }

        foreach ($details->linkedDocuments as $index => $linkedDocument) {
            $this->runNested('linked_documents.'.$index, fn () => $this->linkDocuments->execute($item, $linkedDocument, $actor));
        }

        foreach ($details->documents as $index => $document) {
            $this->runNested('documents.'.$index, fn () => $this->uploadDocuments->execute(
                $item,
                $document['file'],
                $document['kind'],
                $document['title'],
                $actor,
            ));
        }

        foreach ($details->photos as $index => $photo) {
            $this->runNested('photos.'.$index, fn () => $this->uploadPhotos->execute(
                $item,
                $photo,
                $actor,
                $index === 0,
                $index,
            ));
        }
    }

    private function runNested(string $prefix, callable $callback): void
    {
        try {
            $callback();
        } catch (ValidationException $exception) {
            $messages = [];
            foreach ($exception->errors() as $key => $errors) {
                $targetKey = in_array($key, ['file', 'photo'], true) ? $prefix : $prefix.'.'.$key;
                foreach ($errors as $message) {
                    $messages[$targetKey][] = $message;
                }
            }

            throw ValidationException::withMessages($messages);
        }
    }

    private function validateReferences(Household $household, InventoryItemData $data): void
    {
        if ($data->categoryId !== null
            && ! InventoryCategory::query()->whereKey($data->categoryId)->exists()) {
            throw ValidationException::withMessages([
                'category_id' => __('inventory.validation.category_invalid'),
            ]);
        }

        if ($data->ownerType === InventoryOwnerType::Member && $data->ownerMemberId === null) {
            throw ValidationException::withMessages([
                'owner_member_id' => __('inventory.validation.owner_member_required'),
            ]);
        }
        if ($data->ownerMemberId !== null
            && ! HouseholdMember::query()->where('household_id', $household->id)->whereKey($data->ownerMemberId)->exists()) {
            throw ValidationException::withMessages([
                'owner_member_id' => __('inventory.validation.owner_member_invalid'),
            ]);
        }

        if ($data->locationId !== null
            && ! InventoryLocation::query()->where('household_id', $household->id)->whereKey($data->locationId)->exists()) {
            throw ValidationException::withMessages([
                'location_id' => __('inventory.validation.location_invalid'),
            ]);
        }
    }
}
