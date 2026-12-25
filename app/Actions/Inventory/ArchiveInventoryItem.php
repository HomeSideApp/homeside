<?php

namespace App\Actions\Inventory;

use App\Data\Inventory\InventoryArchiveData;
use App\Enums\Inventory\InventoryItemLifecycleStatus;
use App\Models\InventoryItem;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Unified archive/retire action for an inventory item, keeping lots and history intact.
 */
final class ArchiveInventoryItem
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly LogInventoryActivity $activity,
    ) {}

    public function execute(InventoryItem $item, InventoryArchiveData $data, User $actor): InventoryItem
    {
        $household = $this->guard->assertWrite($actor, $item->household_id);

        return DB::transaction(function () use ($item, $data, $household, $actor): InventoryItem {
            if ($item->isArchived()) {
                throw ValidationException::withMessages([
                    'item' => __('inventory.validation.item_already_archived'),
                ]);
            }

            $hasActiveLoans = $item->loans()
                ->whereNull('returned_at')
                ->get()
                ->contains(fn ($loan): bool => $loan->outstandingQuantity() > 0);

            if ($hasActiveLoans) {
                throw ValidationException::withMessages([
                    'item' => __('inventory.validation.item_has_active_loans'),
                ]);
            }

            if ($data->replacedByItemId !== null) {
                if ($data->replacedByItemId === $item->id) {
                    throw ValidationException::withMessages([
                        'replaced_by_item_id' => __('inventory.validation.replacement_item_self'),
                    ]);
                }
                $replacementExists = InventoryItem::query()
                    ->where('household_id', $household->id)
                    ->whereKey($data->replacedByItemId)
                    ->exists();
                if (! $replacementExists) {
                    throw ValidationException::withMessages([
                        'replaced_by_item_id' => __('inventory.validation.replacement_item_invalid'),
                    ]);
                }
            }

            $item->update([
                'lifecycle_status' => InventoryItemLifecycleStatus::Archived,
                'archived_at' => now(),
                'archive_reason' => $data->reason,
                'replaced_by_item_id' => $data->replacedByItemId,
            ]);

            $this->activity->execute($household, $item, 'item.archived', $actor, __('inventory.activity.item_archived', ['item' => $item->name]), [
                'reason' => $data->reason?->value,
                'replaced_by_item_id' => $data->replacedByItemId,
                'notes' => $data->notes,
            ]);

            return $item->refresh()->load(['category', 'lots.location', 'units', 'photos', 'restockRule']);
        });
    }
}
