<?php

namespace App\Http\Controllers\Web\Inventory;

use App\Actions\Inventory\AdjustInventoryStock;
use App\Actions\Inventory\ArchiveInventoryItem;
use App\Actions\Inventory\CreateInventoryItem;
use App\Actions\Inventory\IndividualizeInventoryUnits;
use App\Actions\Inventory\ListInventoryLocations;
use App\Actions\Inventory\MoveInventoryItem;
use App\Actions\Inventory\UpdateInventoryItem;
use App\Data\Inventory\AdjustInventoryStockData;
use App\Data\Inventory\IndividualizeInventoryUnitsData;
use App\Data\Inventory\InventoryArchiveData;
use App\Data\Inventory\InventoryItemData;
use App\Data\Inventory\InventoryItemDetailsData;
use App\Data\Inventory\MoveInventoryItemData;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Inventory\Concerns\InteractsWithInventoryWeb;
use App\Http\Requests\Inventory\AdjustInventoryStockRequest;
use App\Http\Requests\Inventory\ArchiveInventoryItemRequest;
use App\Http\Requests\Inventory\IndividualizeInventoryUnitsRequest;
use App\Http\Requests\Inventory\MoveInventoryItemRequest;
use App\Http\Requests\Inventory\StoreInventoryItemRequest;
use App\Http\Requests\Inventory\UpdateInventoryItemRequest;
use App\Http\Resources\Inventory\InventoryItemDetailResource;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Services\Inventory\QrCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Handles the inventory item pages and lifecycle mutations.
 */
final class ItemController extends Controller
{
    use InteractsWithInventoryWeb;

    public function index(Household $household): RedirectResponse
    {
        return to_route('households.inventory.index', $household);
    }

    public function create(Request $request, Household $household): Response
    {
        return Inertia::render('inventory/Items/Create', $this->formProps($request, $household, null));
    }

    public function store(
        StoreInventoryItemRequest $request,
        Household $household,
        CreateInventoryItem $action,
    ): RedirectResponse {
        $validated = $request->validated();
        $item = $action->execute(
            $household,
            InventoryItemData::fromArray($validated),
            $this->authenticatedUser($request),
            InventoryItemDetailsData::fromArray($validated),
        );

        $this->flashToast(__('inventory.toasts.item_created'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function show(Request $request, Household $household, InventoryItem $item): Response
    {
        $this->assertItemBelongsToHousehold($household, $item);
        $user = $this->authenticatedUser($request);
        $props = $this->props();
        $detail = $this->loadItemDetail($item);
        $qrUrl = route('households.inventory.items.qr', ['household' => $household, 'item' => $detail]);

        return Inertia::render('inventory/Items/Show', [
            ...$this->formProps($request, $household, $detail),
            'qr_url' => $qrUrl,
            'qr' => [
                'code' => $detail->code,
                'payload' => app(QrCodeGenerator::class)->itemPayload($detail->code),
                'url' => $qrUrl,
            ],
            'can' => $props->can($user, $household),
        ]);
    }

    public function edit(Request $request, Household $household, InventoryItem $item): Response
    {
        $this->assertItemBelongsToHousehold($household, $item);
        $detail = $this->loadItemDetail($item);

        return Inertia::render('inventory/Items/Edit', $this->formProps($request, $household, $detail));
    }

    public function update(
        UpdateInventoryItemRequest $request,
        Household $household,
        InventoryItem $item,
        UpdateInventoryItem $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        $updated = $action->execute(
            $item,
            InventoryItemData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.item_updated'));

        return to_route('households.inventory.items.show', [$household, $updated]);
    }

    public function archive(
        ArchiveInventoryItemRequest $request,
        Household $household,
        InventoryItem $item,
        ArchiveInventoryItem $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        $action->execute(
            $item,
            InventoryArchiveData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.item_archived'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function move(
        MoveInventoryItemRequest $request,
        Household $household,
        InventoryItem $item,
        MoveInventoryItem $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        $action->execute(
            $item,
            MoveInventoryItemData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.item_moved'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function individualize(
        IndividualizeInventoryUnitsRequest $request,
        Household $household,
        InventoryItem $item,
        IndividualizeInventoryUnits $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        $action->execute(
            $item,
            IndividualizeInventoryUnitsData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.units_individualized'));

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    public function stock(
        AdjustInventoryStockRequest $request,
        Household $household,
        InventoryItem $item,
        AdjustInventoryStock $action,
    ): RedirectResponse {
        $this->assertItemBelongsToHousehold($household, $item);
        $result = $action->execute(
            $item,
            AdjustInventoryStockData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        if ($result->addedToList && $result->listName !== null) {
            $message = __('inventory.toasts.stock_adjusted_added_to_list', ['list' => $result->listName]);
        } elseif ($result->lowStock) {
            $message = __('inventory.toasts.stock_adjusted_low_stock');
        } else {
            $message = __('inventory.toasts.stock_adjusted');
        }
        $this->flashToast($message);

        return to_route('households.inventory.items.show', [$household, $item]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formProps(Request $request, Household $household, ?InventoryItem $item): array
    {
        $user = $this->authenticatedUser($request);
        $props = $this->props();
        $tree = app(ListInventoryLocations::class)->execute($household, $user);
        $itemId = $item?->id;

        return [
            'household' => $props->household($household),
            'categories' => $props->categories($request),
            'locations' => $props->flatLocations($tree, $request),
            'members' => $props->members($household, $request),
            'items' => $props->pickerItems($household, $request, $itemId),
            'item' => $item !== null
                ? (new InventoryItemDetailResource($item))->resolve($request)
                : null,
            'economic_transactions' => $props->economicTransactions($household, $user),
            'linkable_documents' => $props->linkableDocuments($household, $user),
            'shopping_lists' => $props->shoppingLists($household),
            'can' => $props->can($user, $household),
        ];
    }
}
