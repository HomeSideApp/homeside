<?php

namespace App\Http\Controllers\Web;

use App\Actions\Recipes\ListHouseholdRecipes;
use App\Actions\Recipes\ShareRecipe;
use App\Actions\Recipes\UnshareRecipe;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexHouseholdRecipesRequest;
use App\Http\Requests\ShareHouseholdRecipeRequest;
use App\Http\Requests\UnshareHouseholdRecipeRequest;
use App\Models\Household;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Handles recipes shared with households.
 */
final class HouseholdRecipeController extends Controller
{
    /**
     * List the recipes shared with a household.
     *
     * @param  Household  $household  The household model instance.
     * @param  ListHouseholdRecipes  $action  The action responsible for the operation.
     * @return Response The HTTP response.
     */
    public function index(Household $household, ListHouseholdRecipes $action, IndexHouseholdRecipesRequest $request): Response
    {
        $filters = $request->only(['search', 'tag', 'difficulty']);
        $householdRecipes = $action->execute($household, $filters);

        return Inertia::render('recipes/HouseholdIndex', [
            'household' => $household,
            'householdRecipes' => $householdRecipes,
            'filters' => $filters,
            'caption' => sprintf('%d recetas en %s · Cooklang', $householdRecipes->total(), $household->name),
        ]);
    }

    public function share(Household $household, Recipe $recipe, ShareRecipe $action, ShareHouseholdRecipeRequest $request): RedirectResponse
    {
        $action->execute($recipe, $household, $this->authenticatedUser($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Receta compartida con el hogar.']);
    }

    public function unshare(Household $household, Recipe $recipe, UnshareRecipe $action, UnshareHouseholdRecipeRequest $request): RedirectResponse
    {
        $action->execute($recipe, $household, $this->authenticatedUser($request));

        return back()->with('toast', ['type' => 'success', 'message' => __('app.toast.recipe_unshared')]);
    }
}
