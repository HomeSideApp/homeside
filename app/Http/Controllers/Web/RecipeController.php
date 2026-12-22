<?php

namespace App\Http\Controllers\Web;

use App\Actions\Recipes\CreateRecipe;
use App\Actions\Recipes\DeleteRecipe;
use App\Actions\Recipes\GetRecipe;
use App\Actions\Recipes\ListRecipes;
use App\Actions\Recipes\UpdateRecipe;
use App\Data\Recipes\CreateRecipeData;
use App\Data\Recipes\RecipeData;
use App\Enums\AiProviderModule;
use App\Http\Controllers\Controller;
use App\Http\Requests\DeleteRecipeRequest;
use App\Http\Requests\IndexRecipesRequest;
use App\Http\Requests\ManageRecipeRequest;
use App\Http\Requests\StoreRecipeRequest;
use App\Http\Requests\UpdateRecipeRequest;
use App\Http\Requests\UploadRecipeStepImageRequest;
use App\Http\Requests\ViewRecipeRequest;
use App\Models\Household;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\RecipeCollection;
use App\Models\ShoppingList;
use App\Models\User;
use App\Services\Ai\HouseholdAiSettings;
use App\Services\Recipes\RecipeReferenceCatalog;
use App\Services\Recipes\RecipeStepImageManager;
use App\Services\Recipes\RecipeViewerBuilder;
use App\Support\HouseholdAccess;
use HomeSide\AiAgents\Models\AiGlobalSetting;
use HomeSide\AiAgents\Providers\ProviderResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Handles the user's recipe CRUD.
 */
final class RecipeController extends Controller
{
    /**
     * List the user's recipes with filters.
     *
     * @param  ListRecipes  $action  The action responsible for the operation.
     * @return Response The HTTP response.
     */
    public function index(ListRecipes $action, IndexRecipesRequest $request): Response
    {
        $user = $this->authenticatedUser($request);
        $filters = $request->only(['search', 'tag', 'difficulty', 'cuisine', 'collection']);
        $recipes = $action->execute($user, $filters);

        return Inertia::render('recipes/Index', [
            'recipes' => $recipes,
            'filters' => $filters,
            'caption' => sprintf('%d recetas · Cooklang', $recipes->total()),
            'collections' => fn () => RecipeCollection::query()
                ->where('owner_id', $user->id)
                ->orderBy('path')
                ->get(['id', 'path']),
        ]);
    }

    /**
     * Show the recipe creation form.
     *
     * @return Response The HTTP response.
     */
    public function create(Request $request, RecipeReferenceCatalog $referenceCatalog): Response
    {
        $user = $this->authenticatedUser($request);
        $householdId = $user->active_household_id;
        $resolver = app(ProviderResolver::class);
        $useTenantConfiguration = app(HouseholdAiSettings::class)->useOwnAi($householdId);
        $hasAiProvider = $resolver->resolve('recipes', $user->id, $householdId, $useTenantConfiguration) !== null;

        $aiExtraPrompt = $this->getCombinedExtraPrompt(AiProviderModule::Recipes);
        $activeHousehold = $this->activeHousehold($user);

        // Receta pre-generada por el Assistant (vía query param ?recipe=key)
        $draft = null;
        if ($request->filled('recipe')) {
            $draft = $request->session()->pull("ai_recipe_{$request->input('recipe')}");
        }

        return Inertia::render('recipes/Create', [
            'products' => fn () => Product::query()
                ->select('id', 'name', 'is_personal')
                ->withTranslationData()
                ->where('is_personal', false)
                ->orWhere('created_by', $user->id)
                ->get()
                ->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->localized('name'),
                    'is_personal' => $product->is_personal,
                ])
                ->values(),
            'hasAiProvider' => $hasAiProvider,
            'aiExtraPrompt' => $aiExtraPrompt,
            'draft' => $draft,
            'referenceRecipes' => fn () => Recipe::query()
                ->where('owner_id', $user->id)
                ->with('collection')
                ->orderBy('name')
                ->get(['id', 'name', 'collection_id']),
            'subrecipeCatalog' => fn () => $referenceCatalog->editorCatalog($user, $activeHousehold),
            'collections' => fn () => RecipeCollection::query()
                ->where('owner_id', $user->id)
                ->orderBy('path')
                ->get(['id', 'path']),
        ]);
    }

    /**
     * Create a new recipe.
     *
     * @param  StoreRecipeRequest  $request  The incoming HTTP request.
     * @param  CreateRecipe  $action  The action responsible for the operation.
     * @return RedirectResponse The HTTP response.
     */
    public function store(StoreRecipeRequest $request, CreateRecipe $action): RedirectResponse
    {
        $data = CreateRecipeData::fromArray($request->validated());
        $user = $this->authenticatedUser($request);

        $recipe = $action->execute($data, $user);

        return redirect()->route('recipes.show', $recipe)
            ->with('toast', ['type' => 'success', 'message' => 'Receta creada correctamente.']);
    }

    /**
     * Show a recipe's detail page.
     *
     * @param  Recipe  $recipe  The recipe model instance.
     * @param  GetRecipe  $action  The action responsible for the operation.
     * @return Response The HTTP response.
     */
    public function show(
        Recipe $recipe,
        GetRecipe $action,
        RecipeViewerBuilder $viewer,
        ViewRecipeRequest $request,
    ): Response {
        $user = $this->authenticatedUser($request);

        $result = $action->execute($recipe, $user);

        $household = $this->resolveScopeHousehold($result['recipe'], $user);
        $recipePayload = $viewer->recipePayload($result['recipe'], $user);
        $productsPanel = $viewer->productsPanel($result['recipe']);

        $canAddToShoppingList = $user->getPermissionRouteNames()->contains('households.recipes.add-to-list');

        return Inertia::render('recipes/Show', [
            'recipe' => $recipePayload,
            'meta' => $viewer->meta($result['recipe'], $household),
            'products_panel' => $productsPanel,
            'products_count' => $productsPanel['count'],
            'can' => [
                'update' => $user->can('update', $recipe),
                'delete' => $user->can('delete', $recipe),
                'share' => $user->can('share', $recipe),
                'fork' => $user->can('fork', $recipe),
                'addToShoppingList' => $canAddToShoppingList,
            ],
            'shoppingLists' => fn (): array => $canAddToShoppingList
                ? $this->availableShoppingLists($user, $recipe)
                : [],
        ]);
    }

    /**
     * Household shopping lists this recipe can be added to by the given user.
     *
     * @return list<array{id: string, name: string, household_id: string|null, household_name: string|null}>
     */
    private function availableShoppingLists(User $user, Recipe $recipe): array
    {
        $access = app(HouseholdAccess::class);
        $householdIds = array_values(array_intersect(
            $access->householdIds($user, 'shopping_lists', true),
            $access->householdIds($user, 'recipes', true),
        ));

        if ($recipe->owner_id !== $user->id) {
            $householdIds = array_values(array_intersect(
                $householdIds,
                $recipe->households->pluck('id')->all(),
            ));
        }

        if ($householdIds === []) {
            return [];
        }

        return array_values(ShoppingList::query()
            ->whereIn('household_id', $householdIds)
            ->with('household:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'household_id'])
            ->map(fn (ShoppingList $list): array => [
                'id' => $list->id,
                'name' => $list->name,
                'household_id' => $list->household_id,
                'household_name' => $list->household?->name,
            ])
            ->all());
    }

    /**
     * Show the recipe editing form.
     *
     * @param  Recipe  $recipe  The recipe model instance.
     * @return Response The HTTP response.
     */
    public function edit(Recipe $recipe, ManageRecipeRequest $request, RecipeReferenceCatalog $referenceCatalog): Response
    {
        $user = $this->authenticatedUser($request);
        $activeHousehold = $this->activeHousehold($user);

        $recipe->load(['sections', 'ingredients.product', 'steps.timers', 'steps.images', 'steps.recipeReferences.referencedRecipe' => fn ($query) => $query->visibleTo($user), 'cookware', 'tags', 'collection']);

        return Inertia::render('recipes/Edit', [
            'recipe' => $recipe,
            'products' => fn () => Product::query()
                ->select('id', 'name', 'is_personal')
                ->withTranslationData()
                ->where('is_personal', false)
                ->orWhere('created_by', $user->id)
                ->get()
                ->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->localized('name'),
                    'is_personal' => $product->is_personal,
                ])
                ->values(),
            'referenceRecipes' => fn () => Recipe::query()
                ->where('owner_id', $user->id)
                ->whereKeyNot($recipe->id)
                ->with('collection')
                ->orderBy('name')
                ->get(['id', 'name', 'collection_id']),
            'subrecipeCatalog' => fn () => $referenceCatalog->editorCatalog($user, $activeHousehold, $recipe->id),
            'collections' => fn () => RecipeCollection::query()
                ->where('owner_id', $user->id)
                ->orderBy('path')
                ->get(['id', 'path']),
        ]);
    }

    /**
     * Update an existing recipe.
     *
     * @param  UpdateRecipeRequest  $request  The incoming HTTP request.
     * @param  Recipe  $recipe  The recipe model instance.
     * @param  UpdateRecipe  $action  The action responsible for the operation.
     * @return RedirectResponse The HTTP response.
     */
    public function update(UpdateRecipeRequest $request, Recipe $recipe, UpdateRecipe $action): RedirectResponse
    {

        $data = RecipeData::fromArray(array_merge($request->validated(), ['id' => $recipe->id]));
        $action->execute($recipe, $data);

        return redirect()->route('recipes.show', $recipe)
            ->with('toast', ['type' => 'success', 'message' => 'Receta actualizada correctamente.']);
    }

    /**
     * Delete a recipe.
     *
     * @param  Recipe  $recipe  The recipe model instance.
     * @param  DeleteRecipe  $action  The action responsible for the operation.
     * @return RedirectResponse The HTTP response.
     */
    public function destroy(Recipe $recipe, DeleteRecipe $action, DeleteRecipeRequest $request): RedirectResponse
    {

        $action->execute($recipe);

        return redirect()->route('recipes.index')
            ->with('toast', ['type' => 'success', 'message' => 'Receta eliminada correctamente.']);
    }

    /**
     * Show the recipe in cooking mode.
     *
     * @param  Recipe  $recipe  The recipe model instance.
     * @param  GetRecipe  $action  The action responsible for the operation.
     * @return Response The HTTP response.
     */
    public function cook(
        Recipe $recipe,
        GetRecipe $action,
        RecipeViewerBuilder $viewer,
        ViewRecipeRequest $request,
    ): Response {
        $user = $this->authenticatedUser($request);

        $result = $action->execute($recipe, $user);
        $household = $this->resolveScopeHousehold($result['recipe'], $user);
        $productsPanel = $viewer->productsPanel($result['recipe']);

        return Inertia::render('recipes/Cook', [
            'recipe' => $viewer->recipePayload($result['recipe'], $user),
            'meta' => $viewer->meta($result['recipe'], $household),
            'products_panel' => $productsPanel,
            'products_count' => $productsPanel['count'],
            'linked_recipes' => $viewer->linkedRecipes($result['recipe'], $user),
            'main_recipe' => [
                'id' => $result['recipe']->id,
                'name' => $result['recipe']->name,
            ],
        ]);
    }

    /**
     * Upload a photo for one of the recipe's steps.
     */
    public function storeStepImage(
        Recipe $recipe,
        UploadRecipeStepImageRequest $request,
        RecipeStepImageManager $stepImages,
    ): RedirectResponse {
        $validated = $request->validated();
        $stepId = $request->route('step');
        $step = $recipe->steps()->whereKey($stepId)->firstOrFail();

        $stepImages->addUploadedImage($step, $validated['image']);

        return back()->with('toast', ['type' => 'success', 'message' => 'Foto del paso añadida.']);
    }

    /**
     * Delete one photo of one of the recipe's steps.
     */
    public function destroyStepImageItem(
        Recipe $recipe,
        ManageRecipeRequest $request,
        RecipeStepImageManager $stepImages,
    ): RedirectResponse {
        $stepId = $request->route('step');
        $step = $recipe->steps()->whereKey($stepId)->firstOrFail();
        $image = $step->images()->whereKey($request->route('image'))->firstOrFail();

        $stepImages->deleteImage($image);

        return back()->with('toast', ['type' => 'success', 'message' => 'Foto del paso eliminada.']);
    }

    /**
     * Delete every photo of one of the recipe's steps (legacy single-photo route).
     */
    public function destroyStepImage(
        Recipe $recipe,
        ManageRecipeRequest $request,
        RecipeStepImageManager $stepImages,
    ): RedirectResponse {
        $stepId = $request->route('step');
        $step = $recipe->steps()->whereKey($stepId)->firstOrFail();

        $stepImages->deleteAllForStep($step);

        return back()->with('toast', ['type' => 'success', 'message' => 'Fotos del paso eliminadas.']);
    }

    /**
     * Load the recipe's accessible household shares and pick the active one
     * when present, otherwise the first accessible share.
     */
    private function resolveScopeHousehold(Recipe $recipe, User $user): ?Household
    {
        $householdIds = app(HouseholdAccess::class)->householdIds($user, 'recipes');

        $recipe->load(['households' => fn ($query) => $query->whereIn('households.id', $householdIds)]);

        return $recipe->households->firstWhere('id', $user->active_household_id)
            ?? $recipe->households->first();
    }

    /**
     * Resolve the user's active household when it exists.
     */
    private function activeHousehold(User $user): ?Household
    {
        if ($user->active_household_id === null) {
            return null;
        }

        return Household::query()->find($user->active_household_id);
    }

    /**
     * Get the combined extra prompt: module prompt plus global prompt.
     */
    private function getCombinedExtraPrompt(AiProviderModule $module): ?string
    {
        $parts = [];

        $modulePrompt = AiGlobalSetting::forModule($module->value)->value('extra_prompt');
        if ($modulePrompt !== null && $modulePrompt !== '') {
            $parts[] = $modulePrompt;
        }

        $globalPrompt = AiGlobalSetting::global()->value('extra_prompt');
        if ($globalPrompt !== null && $globalPrompt !== '') {
            $parts[] = $globalPrompt;
        }

        return $parts !== [] ? implode("\n\n", $parts) : null;
    }
}
