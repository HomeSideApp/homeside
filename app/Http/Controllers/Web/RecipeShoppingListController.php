<?php

namespace App\Http\Controllers\Web;

use App\Actions\Recipes\AddToShoppingList;
use App\Actions\Recipes\ConfirmRecipeShoppingList;
use App\Actions\Recipes\PreviewRecipeShoppingList;
use App\Data\Recipes\AddToListData;
use App\Http\Controllers\Controller;
use App\Http\Requests\AddToListRequest;
use App\Http\Requests\ConfirmRecipeShoppingListRequest;
use App\Http\Requests\PreviewRecipeShoppingListRequest;
use App\Models\Household;
use App\Models\Recipe;
use App\Models\ShoppingList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Adds recipe ingredients to a shopping list.
 */
final class RecipeShoppingListController extends Controller
{
    /**
     * Add a recipe's ingredients to a shopping list.
     *
     * @param  Recipe  $recipe  The recipe model instance.
     * @param  ShoppingList  $list  The shopping list model instance.
     * @param  AddToListRequest  $request  The incoming HTTP request.
     * @param  AddToShoppingList  $action  The action responsible for the operation.
     * @return RedirectResponse The HTTP response.
     */
    public function store(
        Recipe $recipe,
        ShoppingList $list,
        AddToListRequest $request,
        AddToShoppingList $action
    ): RedirectResponse {
        $data = AddToListData::fromArray($request->validated());

        $action->execute($recipe, $list, $data, $this->authenticatedUser($request));

        return back()->with('toast', [
            'type' => 'success',
            'message' => __('app.toast.ingredients_added_to_list'),
        ]);
    }

    /**
     * Preview destination lists and the resolution of the recipe products.
     */
    public function preview(
        Recipe $recipe,
        PreviewRecipeShoppingListRequest $request,
        PreviewRecipeShoppingList $action,
    ): JsonResponse {
        $validated = $request->validated();
        $listId = is_string($validated['list_id'] ?? null) ? $validated['list_id'] : null;
        $targetServings = isset($validated['target_servings']) ? (int) $validated['target_servings'] : null;

        $payload = $action->execute(
            $recipe,
            $this->authenticatedUser($request),
            $this->routeHousehold($request),
            $listId,
            $targetServings,
        );

        return response()->json($payload);
    }

    /**
     * Preview destination lists and resolution rows in the household scope.
     */
    public function householdPreview(
        Household $household,
        Recipe $recipe,
        PreviewRecipeShoppingListRequest $request,
        PreviewRecipeShoppingList $action,
    ): JsonResponse {
        $validated = $request->validated();
        $listId = is_string($validated['list_id'] ?? null) ? $validated['list_id'] : null;
        $targetServings = isset($validated['target_servings']) ? (int) $validated['target_servings'] : null;

        $payload = $action->execute(
            $recipe,
            $this->authenticatedUser($request),
            $household,
            $listId,
            $targetServings,
        );

        return response()->json($payload);
    }

    /**
     * Confirm the selected rows and write them into the destination list.
     */
    public function confirm(
        Recipe $recipe,
        ConfirmRecipeShoppingListRequest $request,
        ConfirmRecipeShoppingList $action,
    ): RedirectResponse {
        $action->execute(
            $recipe,
            $this->authenticatedUser($request),
            $this->routeHousehold($request),
            $request->validated(),
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => __('app.toast.ingredients_added_to_list'),
        ]);
    }

    /**
     * Confirm the selected rows in the household scope.
     */
    public function householdConfirm(
        Household $household,
        Recipe $recipe,
        ConfirmRecipeShoppingListRequest $request,
        ConfirmRecipeShoppingList $action,
    ): RedirectResponse {
        $action->execute(
            $recipe,
            $this->authenticatedUser($request),
            $household,
            $request->validated(),
        );

        return back()->with('toast', [
            'type' => 'success',
            'message' => __('app.toast.ingredients_added_to_list'),
        ]);
    }

    private function routeHousehold(Request $request): ?Household
    {
        $household = $request->route('household');

        if ($household instanceof Household) {
            return $household;
        }

        return is_string($household) && $household !== ''
            ? Household::query()->find($household)
            : null;
    }
}
