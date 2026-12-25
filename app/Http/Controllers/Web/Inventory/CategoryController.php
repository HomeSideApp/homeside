<?php

namespace App\Http\Controllers\Web\Inventory;

use App\Actions\Inventory\CreateInventoryCategory;
use App\Actions\Inventory\DeleteInventoryCategory;
use App\Actions\Inventory\ListInventoryCategories;
use App\Actions\Inventory\UpdateInventoryCategory;
use App\Data\Inventory\InventoryCategoryData;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Inventory\Concerns\InteractsWithInventoryWeb;
use App\Http\Requests\Inventory\DeleteInventoryCategoryRequest;
use App\Http\Requests\Inventory\StoreInventoryCategoryRequest;
use App\Http\Requests\Inventory\UpdateInventoryCategoryRequest;
use App\Http\Resources\Inventory\InventoryCategoryResource;
use App\Models\Household;
use App\Models\InventoryCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Renders the household inventory categories management table and admin mutations.
 */
final class CategoryController extends Controller
{
    use InteractsWithInventoryWeb;

    public function index(Request $request, Household $household, ListInventoryCategories $action): Response
    {
        $user = $this->authenticatedUser($request);
        $props = $this->props();
        $search = trim((string) $request->query('search', ''));
        $categories = $action->execute($household, $user);
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $categories = $categories->filter(
                fn (InventoryCategory $category): bool => str_contains(mb_strtolower($category->name), $needle)
            )->values();
        }
        $can = $props->can($user, $household);

        return Inertia::render('inventory/Categories/Index', [
            'household' => $props->household($household),
            'categories' => InventoryCategoryResource::collection($categories)->resolve($request),
            'can_manage' => $can['manage_categories'],
            'can' => $can,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(
        StoreInventoryCategoryRequest $request,
        Household $household,
        CreateInventoryCategory $action,
    ): RedirectResponse {
        $action->execute(
            $household,
            InventoryCategoryData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.category_created'));

        return to_route('households.inventory.categories.index', $household);
    }

    public function update(
        UpdateInventoryCategoryRequest $request,
        Household $household,
        InventoryCategory $category,
        UpdateInventoryCategory $action,
    ): RedirectResponse {
        $this->assertHouseholdOwns($household, $category->household_id);
        $action->execute(
            $category,
            InventoryCategoryData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        $this->flashToast(__('inventory.toasts.category_updated'));

        return to_route('households.inventory.categories.index', $household);
    }

    public function destroy(
        DeleteInventoryCategoryRequest $request,
        Household $household,
        InventoryCategory $category,
        DeleteInventoryCategory $action,
    ): RedirectResponse {
        $this->assertHouseholdOwns($household, $category->household_id);
        $action->execute($category, $this->authenticatedUser($request));

        $this->flashToast(__('inventory.toasts.category_deleted'));

        return to_route('households.inventory.categories.index', $household);
    }
}
