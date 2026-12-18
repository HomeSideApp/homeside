<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Products\QuickCreateProduct;
use App\Http\Controllers\Controller;
use App\Http\Requests\QuickCreateProductRequest;
use App\Http\Requests\RecentProductsRequest;
use App\Http\Requests\SearchProductsRequest;
use App\Http\Resources\Products\ProductResource;
use App\Models\ListItem;
use App\Models\Product;
use App\Models\ProductUsage;
use App\Models\ShoppingList;
use App\Support\HouseholdAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Class ProductSearchController
 *
 * This controller handles the API endpoints for searching, listing recent and
 * quickly creating products.
 */
final class ProductSearchController extends Controller
{
    /**
     * Search products by the given query.
     *
     * @param  SearchProducts  $action  The action that performs the product search.
     * @return AnonymousResourceCollection The collection of matching product resources.
     */
    public function search(SearchProductsRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();
        $products = Product::query()
            ->withTranslationData()
            ->with(['category' => fn ($query) => $query->withTranslationData()])
            ->matchingName($validated['q'])
            ->visibleToUser($this->authenticatedUser($request)->id)
            ->when($validated['category_id'] ?? null, fn ($query, string $categoryId) => $query->where('category_id', $categoryId))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($validated['perPage'] ?? 20)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    /**
     * List the recently used products of the authenticated user.
     *
     * @param  GetRecentProducts  $action  The action that retrieves the recent products.
     * @return AnonymousResourceCollection The collection of recent product resources.
     */
    public function recent(RecentProductsRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();
        $user = $this->authenticatedUser($request);

        $excludedProductIds = [];
        $excludeListId = $validated['exclude_list_id'] ?? null;

        if (is_string($excludeListId) && $excludeListId !== '') {
            // Sólo listas accesibles para el usuario: una lista ajena se ignora
            // (no se usa como oráculo de productos pendientes).
            $accessibleList = ShoppingList::query()
                ->whereKey($excludeListId)
                ->where(function ($query) use ($user): void {
                    $query->where(function ($personal) use ($user): void {
                        $personal->whereNull('household_id')->where('created_by', $user->id);
                    });

                    if ($user->households_enabled) {
                        $query->orWhere(function ($household) use ($user): void {
                            $household->whereNotNull('household_id')
                                ->whereIn('household_id', app(HouseholdAccess::class)->householdIds($user, 'shopping_lists'));
                        });
                    }
                })
                ->first();

            if ($accessibleList !== null) {
                $excludedProductIds = ListItem::query()
                    ->where('list_id', $accessibleList->id)
                    ->where('is_checked', false)
                    ->whereNotNull('product_id')
                    ->pluck('product_id')
                    ->unique()
                    ->values()
                    ->all();
            }
        }

        $products = ProductUsage::query()
            ->with(['product' => fn ($query) => $query->withTranslationData(), 'product.category' => fn ($query) => $query->withTranslationData()])
            ->where('user_id', $user->id)
            ->when($excludedProductIds !== [], fn ($query) => $query->whereNotIn('product_id', $excludedProductIds))
            ->when($validated['household_id'] ?? null, fn ($query, string $householdId) => $query->whereHas('list', fn ($listQuery) => $listQuery->where('household_id', $householdId)))
            ->orderByDesc('last_used_at')
            ->orderByDesc('id')
            ->limit($validated['limit'] ?? 20)
            ->get()
            ->pluck('product')
            ->filter()
            ->unique('id')
            ->values();

        return ProductResource::collection($products);
    }

    /**
     * Quickly create a product from the given name.
     *
     * @param  QuickCreateProductRequest  $request  The validated request containing the product name.
     * @param  QuickCreateProduct  $action  The action that creates the product.
     * @return JsonResponse The JSON response with the created product resource.
     */
    public function quickCreate(QuickCreateProductRequest $request, QuickCreateProduct $action): JsonResponse
    {
        $product = $action->execute(
            $request->input('name'),
            $this->authenticatedUser($request)->id
        );

        return ProductResource::make($product)
            ->response()
            ->setStatusCode(201);
    }
}
