<?php

namespace App\Http\Controllers\Web\Inventory\Concerns;

use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Services\Inventory\InventoryWebProps;
use Inertia\Inertia;

/**
 * Shared household scoping, relation loading and toast helpers for inventory web controllers.
 */
trait InteractsWithInventoryWeb
{
    protected function props(): InventoryWebProps
    {
        return app(InventoryWebProps::class);
    }

    protected function assertHouseholdOwns(Household $household, ?string $householdId): void
    {
        abort_unless($householdId === $household->id, 404);
    }

    protected function assertItemBelongsToHousehold(Household $household, InventoryItem $item): void
    {
        $this->assertHouseholdOwns($household, $item->household_id);
    }

    protected function flashToast(string $message, string $type = 'success'): void
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);
    }

    protected function loadItemDetail(InventoryItem $item): InventoryItem
    {
        return InventoryItem::query()->findOrFail($item->id)->load([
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
    }

    protected function loadLoan(InventoryLoan $loan): InventoryLoan
    {
        return $loan->load([
            'contact',
            'creator',
            'item.category',
            'item.lots.location',
            'item.units',
            'item.photos',
            'item.loans',
            'item.incidents',
            'item.warranties',
            'item.maintenanceTasks',
            'item.ownerMember.user',
        ]);
    }

    /**
     * @param  list<string>  $extraRelations
     * @return list<string>
     */
    protected function loanRelations(array $extraRelations = []): array
    {
        return array_merge([
            'contact',
            'creator',
            'item.category',
            'item.lots.location',
            'item.units',
            'item.photos',
            'item.loans',
            'item.incidents',
            'item.warranties',
            'item.maintenanceTasks',
            'item.ownerMember.user',
        ], $extraRelations);
    }
}
