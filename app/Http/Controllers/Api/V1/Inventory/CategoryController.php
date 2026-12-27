<?php

namespace App\Http\Controllers\Api\V1\Inventory;

use App\Actions\Inventory\ListInventoryCategories;
use App\Http\Controllers\Api\V1\Inventory\Concerns\InteractsWithInventoryApi;
use App\Http\Controllers\Controller;
use App\Http\Resources\Inventory\InventoryCategoryResource;
use App\Models\Household;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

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
            trim((string) ($validated['search'] ?? '')),
            (int) ($validated['per_page'] ?? 10),
            (int) ($validated['page'] ?? 1),
        );

        return InventoryCategoryResource::collection($paginator);
    }
}
