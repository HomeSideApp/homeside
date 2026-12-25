<?php

namespace App\Http\Controllers\Web\Inventory;

use App\Actions\Inventory\AssignItemsToLocation;
use App\Actions\Inventory\ListInventoryLocations;
use App\Actions\Inventory\ResolveInventoryCode;
use App\Data\Inventory\AssignItemsToLocationData;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Inventory\Concerns\InteractsWithInventoryWeb;
use App\Http\Requests\Inventory\AssignItemsToLocationRequest;
use App\Http\Resources\Inventory\InventoryItemResource;
use App\Http\Resources\Inventory\InventoryLocationResource;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Renders the inventory main dashboard, storage workspace, QR scan resolver and bulk move endpoint.
 */
final class InventoryController extends Controller
{
    use InteractsWithInventoryWeb;

    public function index(Request $request, Household $household, ListInventoryLocations $locations): Response
    {
        $user = $this->authenticatedUser($request);
        $props = $this->props();
        $tree = $locations->execute($household, $user);
        $filters = $props->filters($request);
        $selectedNode = $props->findLocationNode($tree, $filters['location_id']);
        $items = $props->paginateItems($household, $filters);

        return Inertia::render('inventory/Index', [
            'household' => $props->household($household),
            'tree' => InventoryLocationResource::collection($tree)->resolve($request),
            'selected_location' => $selectedNode !== null ? $props->locationDetail($selectedNode, $request) : null,
            'locations' => $props->flatLocations($tree, $request),
            'categories' => $props->categories($household, $request),
            'items' => [
                'data' => InventoryItemResource::collection($items->items())->resolve($request),
                'meta' => [
                    'current_page' => $items->currentPage(),
                    'last_page' => $items->lastPage(),
                    'per_page' => $items->perPage(),
                    'total' => $items->total(),
                    'from' => $items->firstItem(),
                    'to' => $items->lastItem(),
                ],
                'links' => [
                    'first' => $items->url(1),
                    'last' => $items->url(max(1, $items->lastPage())),
                    'prev' => $items->previousPageUrl(),
                    'next' => $items->nextPageUrl(),
                ],
            ],
            'filters' => $filters,
            'stats' => $props->stats($household),
            'can' => $props->can($user, $household),
        ]);
    }

    public function storage(Request $request, Household $household, ListInventoryLocations $locations): Response
    {
        $user = $this->authenticatedUser($request);
        $props = $this->props();
        $tree = $locations->execute($household, $user);
        $requestedId = $request->query('location_id');
        $selectedNode = $props->findLocationNode($tree, is_string($requestedId) ? $requestedId : null);

        return Inertia::render('inventory/Storage', [
            'household' => $props->household($household),
            'tree' => InventoryLocationResource::collection($tree)->resolve($request),
            'selected_location' => $selectedNode !== null ? $props->locationDetail($selectedNode, $request) : null,
            'locations' => $props->flatLocations($tree, $request),
            'categories' => $props->categories($household, $request),
            'stats' => $props->storageStats($household),
            'can' => $props->can($user, $household),
        ]);
    }

    public function scan(Request $request, Household $household, ResolveInventoryCode $resolver): RedirectResponse
    {
        $code = $request->query('code');
        $resolved = is_string($code) && trim($code) !== ''
            ? $resolver->execute($code, $household)
            : null;

        if ($resolved instanceof InventoryItem) {
            return to_route('households.inventory.items.show', [$household, $resolved]);
        }
        if ($resolved instanceof InventoryLocation) {
            return to_route('households.inventory.locations.show', [$household, $resolved]);
        }

        return to_route('households.inventory.index', $household)
            ->withErrors(['code' => __('inventory.validation.scan_not_found')]);
    }

    public function assign(
        AssignItemsToLocationRequest $request,
        Household $household,
        AssignItemsToLocation $action,
    ): RedirectResponse {
        $validated = $request->validated();
        $location = InventoryLocation::query()
            ->where('household_id', $household->id)
            ->find($validated['location_id']);
        abort_unless($location instanceof InventoryLocation, 404);

        $action->execute(
            $location,
            AssignItemsToLocationData::fromArray($validated),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.items_assigned'));

        return back();
    }
}
