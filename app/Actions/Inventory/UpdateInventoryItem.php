<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\InventoryItemData;
use App\Enums\Inventory\InventoryOwnerType;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryItemLocation;
use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use App\Services\Inventory\InventoryLotManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Updates an inventory item and reconciles its bulk lots with the editable quantity and primary location.
 */
final class UpdateInventoryItem
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly InventoryLotManager $lots,
        private readonly ResolveInventoryEconomyLink $economyLinks,
        private readonly EvaluateInventoryLowStock $lowStock,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryItem $item, InventoryItemData $data, User $actor): InventoryItem
    {
        $household = $this->guard->assertWrite($actor, $item->household_id);
        $this->validateReferences($household, $data);

        return DB::transaction(function () use ($item, $data, $household, $actor): InventoryItem {
            $oldQuantity = round((float) $item->quantity, 2);
            $newQuantity = $data->quantity !== null ? round($data->quantity, 2) : $oldQuantity;
            if ($newQuantity < 0) {
                throw ValidationException::withMessages([
                    'quantity' => __('inventory.validation.quantity_must_be_non_negative'),
                ]);
            }

            $existingLots = InventoryItemLocation::query()
                ->where('inventory_item_id', $item->id)
                ->where('quantity', '>', 0)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();
            $lotsSum = round((float) $existingLots->sum('quantity'), 2);
            if ($newQuantity + 0.0001 < $lotsSum) {
                throw ValidationException::withMessages([
                    'quantity' => __('inventory.validation.quantity_below_located'),
                ]);
            }

            $acquisitionTransactionId = $this->economyLinks->execute(
                $household,
                $actor,
                $data->acquisitionLink,
                $data->purchasePriceMinor ?? $item->purchase_price_minor,
                $data->currency ?? $item->currency,
                $data->name.' — '.__('inventory.activity.acquisition_title'),
                $data->acquiredAt ?? $item->acquired_at,
            );
            $installationTransactionId = $this->economyLinks->execute(
                $household,
                $actor,
                $data->installationLink,
                $data->installationCostMinor ?? $item->installation_cost_minor,
                $data->currency ?? $item->currency,
                $data->name.' — '.__('inventory.activity.installation_title'),
                $data->installedAt ?? $item->installed_at,
            );

            $item->update([
                'category_id' => $data->categoryId,
                'name' => $data->name,
                'description' => $data->description,
                'barcode' => $data->barcode,
                'quantity' => $newQuantity,
                'unit' => $data->unit,
                'condition' => $data->condition,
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
                'economic_transaction_id' => $acquisitionTransactionId
                    ?? $data->economicTransactionId
                    ?? ($data->clearAcquisitionLink ? null : $item->economic_transaction_id),
                'installed_at' => $data->installedAt,
                'commissioned_at' => $data->commissionedAt,
                'installer_name' => $data->installerName,
                'installation_cost_minor' => $data->installationCostMinor,
                'installation_economic_transaction_id' => $installationTransactionId
                    ?? $data->installationEconomicTransactionId
                    ?? ($data->clearInstallationLink ? null : $item->installation_economic_transaction_id),
                'notes' => $data->notes,
                'last_reviewed_at' => $data->lastReviewedAt,
            ]);

            $existingLocationIds = array_values(array_map('strval', $existingLots->pluck('location_id')->unique()->values()->all()));
            $this->reconcileLots($item->refresh(), $data->locationId, $oldQuantity, $newQuantity, $lotsSum, $existingLocationIds);

            $this->activity->execute($household, $item, 'item.updated', $actor, __('inventory.activity.item_updated', ['item' => $item->name]));

            $this->lowStock->execute($item, $actor, false);

            return $item->refresh()->load(['category', 'lots.location', 'units', 'photos', 'restockRule', 'ownerMember']);
        });
    }

    /**
     * @param  list<string>  $existingLocationIds
     */
    private function reconcileLots(
        InventoryItem $item,
        ?string $targetLocationId,
        float $oldQuantity,
        float $newQuantity,
        float $lotsSum,
        array $existingLocationIds,
    ): void {
        if ($targetLocationId !== null) {
            $allAtTarget = $existingLocationIds !== [] && count($existingLocationIds) === 1 && $existingLocationIds[0] === $targetLocationId;
            if ($existingLocationIds !== [] && ! $allAtTarget) {
                $this->moveLocatedLots($item, $targetLocationId, $lotsSum);
            }

            if ($existingLocationIds === [] && $newQuantity > 0) {
                $this->lots->addToLocation($item, $targetLocationId, $newQuantity);
            } elseif ($newQuantity > $oldQuantity) {
                $this->lots->addToLocation($item, $targetLocationId, round($newQuantity - $oldQuantity, 2));
            } elseif ($existingLocationIds === [] && $newQuantity <= 0) {
                // no bulk to locate
            } elseif ($allAtTarget && $newQuantity < $oldQuantity && $lotsSum > $newQuantity) {
                $this->lots->consumeFromLots($item, round($lotsSum - $newQuantity, 2));
            }
        } elseif ($lotsSum > $newQuantity) {
            throw ValidationException::withMessages([
                'quantity' => __('inventory.validation.quantity_below_located'),
            ]);
        }

        if ($targetLocationId !== null) {
            $located = $this->lots->locatedBulk($item);
            if ($located > $newQuantity + 0.0001) {
                $this->lots->consumeFromLots($item, round($located - $newQuantity, 2));
            }
        }
    }

    private function moveLocatedLots(InventoryItem $item, string $targetLocationId, float $lotsSum): void
    {
        $existingNotes = InventoryItemLocation::query()
            ->where('inventory_item_id', $item->id)
            ->where('location_id', $targetLocationId)
            ->value('notes');

        InventoryItemLocation::query()
            ->where('inventory_item_id', $item->id)
            ->where('location_id', '!=', $targetLocationId)
            ->delete();

        InventoryItemLocation::query()->updateOrCreate(
            ['inventory_item_id' => $item->id, 'location_id' => $targetLocationId],
            ['quantity' => $lotsSum, 'notes' => $existingNotes],
        );
    }

    private function validateReferences(Household $household, InventoryItemData $data): void
    {
        if ($data->categoryId !== null
            && ! InventoryCategory::query()->where('household_id', $household->id)->whereKey($data->categoryId)->exists()) {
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
