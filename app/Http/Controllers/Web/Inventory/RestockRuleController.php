<?php

namespace App\Http\Controllers\Web\Inventory;

use App\Actions\Inventory\DeleteRestockRule;
use App\Actions\Inventory\UpdateRestockRule;
use App\Data\Inventory\InventoryRestockRuleData;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Inventory\Concerns\InteractsWithInventoryWeb;
use App\Http\Requests\Inventory\DeleteRestockRuleRequest;
use App\Http\Requests\Inventory\UpdateRestockRuleRequest;
use App\Models\Household;
use App\Models\InventoryItem;
use Illuminate\Http\RedirectResponse;

/**
 * Handles restock rule upsert and removal from the item detail page.
 */
final class RestockRuleController extends Controller
{
    use InteractsWithInventoryWeb;

    public function update(
        UpdateRestockRuleRequest $request,
        Household $household,
        InventoryItem $item,
        UpdateRestockRule $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        $action->execute(
            $item,
            InventoryRestockRuleData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.restock_rule_updated'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function destroy(
        DeleteRestockRuleRequest $request,
        Household $household,
        InventoryItem $item,
        DeleteRestockRule $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        $action->execute($item, $this->authenticatedUser($request));

        $this->flashToast(__('inventory.toasts.restock_rule_deleted'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }
}
