<?php

namespace App\Http\Controllers\Web\Admin;

use App\Actions\Inventory\CreateInventoryCategory;
use App\Actions\Inventory\DeleteInventoryCategory;
use App\Actions\Inventory\ListInventoryCategories;
use App\Actions\Inventory\UpdateInventoryCategory;
use App\Data\Inventory\InventoryCategoryData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\DeleteInventoryCategoryRequest;
use App\Http\Requests\Inventory\StoreInventoryCategoryRequest;
use App\Http\Requests\Inventory\UpdateInventoryCategoryRequest;
use App\Http\Resources\Inventory\InventoryCategoryResource;
use App\Models\InventoryCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform admin management of the global inventory categories and suggested blocks.
 */
final class InventoryCategoryController extends Controller
{
    public function index(Request $request, ListInventoryCategories $action): Response
    {
        $search = trim((string) $request->query('search', ''));
        $perPage = max(1, min(100, (int) $request->query('per_page', 10)));
        $page = max(1, (int) $request->query('page', 1));
        $paginator = $action->paginate($search, $perPage, $page);

        return Inertia::render('admin/InventoryCategories/Index', [
            'categories' => [
                'data' => InventoryCategoryResource::collection($paginator->items())->resolve($request),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'from' => $paginator->firstItem(),
                    'to' => $paginator->lastItem(),
                ],
                'links' => [
                    'first' => $paginator->url(1),
                    'last' => $paginator->url(max(1, $paginator->lastPage())),
                    'prev' => $paginator->previousPageUrl(),
                    'next' => $paginator->nextPageUrl(),
                ],
            ],
            'filters' => ['search' => $search, 'per_page' => $paginator->perPage()],
            'can_manage' => true,
        ]);
    }

    public function store(StoreInventoryCategoryRequest $request, CreateInventoryCategory $action): RedirectResponse
    {
        $action->execute(InventoryCategoryData::fromArray($request->validated()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('inventory.toasts.category_created')]);

        return to_route('admin.inventory-categories.index');
    }

    public function update(
        UpdateInventoryCategoryRequest $request,
        InventoryCategory $category,
        UpdateInventoryCategory $action,
    ): RedirectResponse {
        $action->execute($category, InventoryCategoryData::fromArray($request->validated()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('inventory.toasts.category_updated')]);

        return to_route('admin.inventory-categories.index');
    }

    public function destroy(
        DeleteInventoryCategoryRequest $request,
        InventoryCategory $category,
        DeleteInventoryCategory $action,
    ): RedirectResponse {
        $action->execute($category);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('inventory.toasts.category_deleted')]);

        return to_route('admin.inventory-categories.index');
    }
}
