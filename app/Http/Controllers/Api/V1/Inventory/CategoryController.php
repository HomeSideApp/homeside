<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Inventory\CreateInventoryCategory;
use App\Actions\Inventory\DeleteInventoryCategory;
use App\Actions\Inventory\ListInventoryCategories;
use App\Actions\Inventory\UpdateInventoryCategory;
use App\Data\Inventory\InventoryCategoryData;
use App\Http\Controllers\Api\V1\Inventory\Concerns\InteractsWithInventoryApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\DeleteInventoryCategoryRequest;
use App\Http\Requests\Inventory\StoreInventoryCategoryRequest;
use App\Http\Requests\Inventory\UpdateInventoryCategoryRequest;
use App\Http\Resources\Inventory\InventoryCategoryResource;
use App\Models\Household;
use App\Models\InventoryCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class CategoryController extends Controller
{
    use InteractsWithInventoryApi;

    public function index(Request $request, Household $household, ListInventoryCategories $action): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $paginator = $action->paginate(
            $household,
            $this->authenticatedUser($request),
            trim((string) ($validated['search'] ?? '')),
            (int) ($validated['per_page'] ?? 10),
            (int) ($validated['page'] ?? 1),
        );

        return InventoryCategoryResource::collection($paginator);
    }

    public function store(
        StoreInventoryCategoryRequest $request,
        Household $household,
        CreateInventoryCategory $action,
    ): JsonResponse {
        $category = $action->execute(
            $household,
            InventoryCategoryData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        return InventoryCategoryResource::make($category)->response()->setStatusCode(201);
    }

    public function update(
        UpdateInventoryCategoryRequest $request,
        Household $household,
        InventoryCategory $category,
        UpdateInventoryCategory $action,
    ): InventoryCategoryResource {
        $this->assertHouseholdMatches($household, $category->household_id);
        $updated = $action->execute(
            $category,
            InventoryCategoryData::fromArray($request->validated()),
            $this->authenticatedUser($request),
        );

        return new InventoryCategoryResource($updated);
    }

    public function destroy(
        DeleteInventoryCategoryRequest $request,
        Household $household,
        InventoryCategory $category,
        DeleteInventoryCategory $action,
    ): Response {
        $this->assertHouseholdMatches($household, $category->household_id);
        $action->execute($category, $this->authenticatedUser($request));

        return response()->noContent();
    }
}
