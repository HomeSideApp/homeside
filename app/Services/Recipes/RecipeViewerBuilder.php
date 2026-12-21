<?php

namespace App\Services\Recipes;

use App\Models\Household;
use App\Models\Recipe;
use App\Models\RecipeReference;
use App\Models\RecipeStep;
use App\Models\RecipeStepImage;
use App\Models\User;

/**
 * Serializes a recipe for the viewer and cook pages with the data those
 * screens render: sections with their steps, linked-recipe chips and
 * linked-recipe step payloads.
 */
final class RecipeViewerBuilder
{
    public function __construct(private readonly RecipeProductsBuilder $products) {}

    /**
     * Build the recipe payload consumed by the viewer and cook pages.
     *
     * @return array<string, mixed>
     */
    public function recipePayload(Recipe $recipe, User $user): array
    {
        $recipe->loadMissing([
            'sections',
            'ingredients.product',
            'steps.timers',
            'steps.images',
            'steps.recipeReferences.referencedRecipe' => fn ($query) => $query->visibleTo($user),
            'steps.cookware',
            'steps.ingredients',
            'cookware',
            'tags',
            'owner',
            'derivedFrom' => fn ($query) => $query->visibleTo($user),
            'collection',
        ]);

        $data = $recipe->toArray();

        if ($recipe->relationLoaded('derivedFrom')) {
            $data['derived_from'] = $recipe->derivedFrom?->toArray();
        }

        $steps = $recipe->steps->values()->map(
            fn (RecipeStep $step): array => $this->stepPayload($step),
        )->all();

        $data['steps'] = $steps;

        $data['sections'] = $recipe->sections->values()->map(function ($section) use ($steps): array {
            $payload = $section->toArray();
            $payload['steps'] = array_values(array_filter(
                $steps,
                fn (array $step): bool => ($step['section_id'] ?? null) === $section->id,
            ));

            return $payload;
        })->all();

        return $data;
    }

    /**
     * Build the viewer header meta block.
     *
     * @return array{household_id: string|null, household_name: string|null, scope_label: string, difficulty: string|null, total_time_seconds: int|null, servings: int|null}
     */
    public function meta(Recipe $recipe, ?Household $household): array
    {
        return [
            'household_id' => $household?->id,
            'household_name' => $household?->name,
            'scope_label' => $household !== null ? $household->name : 'Personal',
            'difficulty' => $recipe->difficulty,
            'total_time_seconds' => $recipe->total_time_seconds,
            'servings' => $recipe->servings,
        ];
    }

    /**
     * Build the products panel for a recipe.
     *
     * @return array{count: int, includes_subrecipe: bool, items: list<array<string, mixed>>, groups: list<array<string, mixed>>, all: list<array<string, mixed>>}
     */
    public function productsPanel(Recipe $recipe): array
    {
        return $this->products->panel($recipe);
    }

    /**
     * Build the cook-mode payload of every recipe linked from the given recipe.
     *
     * @return list<array<string, mixed>>
     */
    public function linkedRecipes(Recipe $recipe, User $user): array
    {
        $visited = [$recipe->id => true];
        $queue = [$recipe];
        $linked = [];

        while ($queue !== []) {
            $current = array_shift($queue);

            $current->loadMissing([
                'steps.recipeReferences.referencedRecipe' => fn ($query) => $query->visibleTo($user),
            ]);

            foreach ($current->steps as $step) {
                foreach ($step->recipeReferences as $reference) {
                    $target = $reference->referencedRecipe;

                    if ($target === null || isset($visited[$target->id])) {
                        continue;
                    }

                    $visited[$target->id] = true;
                    $target->load([
                        'sections',
                        'ingredients.product',
                        'steps.timers',
                        'steps.images',
                        'steps.recipeReferences.referencedRecipe' => fn ($query) => $query->visibleTo($user),
                        'steps.cookware',
                        'steps.ingredients',
                        'cookware',
                        'tags',
                    ]);

                    $steps = $target->steps->values()->map(
                        fn (RecipeStep $step): array => $this->stepPayload($step),
                    )->all();

                    $linked[] = [
                        'id' => $target->id,
                        'name' => $target->name,
                        'description' => $target->description,
                        'servings' => $target->servings,
                        'cover_image_url' => ! empty($target->cover_image_path)
                            ? route('images.show', ['type' => 'recipe', 'uuid' => $target->id])
                            : null,
                        'sections' => $target->sections->toArray(),
                        'steps' => $steps,
                        'cookware' => $target->cookware->toArray(),
                        'ingredients' => $target->ingredients->toArray(),
                        'tags' => $target->tags->pluck('name')->all(),
                    ];

                    $queue[] = $target;
                }
            }
        }

        return $linked;
    }

    /**
     * Build one step payload with its timers, linked-recipe references and image.
     *
     * @return array<string, mixed>
     */
    private function stepPayload(RecipeStep $step): array
    {
        $data = $step->toArray();

        $step->loadMissing([
            'timers',
            'cookware',
            'ingredients',
            'images',
            'recipeReferences.referencedRecipe',
        ]);

        $images = $step->images->values();
        $data['images'] = $images
            ->map(fn (RecipeStepImage $image): array => $image->toPayload())
            ->all();
        $data['image_url'] = $images->first()?->imageUrl();
        $data['image_path'] = $images->first()?->path;

        $data['timers'] = $step->timers->toArray();
        $data['cookware'] = $step->cookware->toArray();
        $data['ingredients'] = $step->ingredients->toArray();
        $data['recipe_references'] = $step->recipeReferences->values()->map(
            fn (RecipeReference $reference): array => $this->referencePayload($reference),
        )->all();

        return $data;
    }

    /**
     * Build one linked-recipe chip payload.
     *
     * @return array<string, mixed>
     */
    private function referencePayload(RecipeReference $reference): array
    {
        $target = $reference->referencedRecipe;

        return [
            'id' => $reference->id,
            'recipe_id' => $reference->recipe_id,
            'recipe_step_id' => $reference->recipe_step_id,
            'referenced_recipe_id' => $reference->referenced_recipe_id,
            'path' => $reference->path,
            'quantity' => $reference->quantity,
            'unit' => $reference->unit,
            'order' => $reference->order,
            'scaled_quantity' => $reference->quantity,
            'scaled_unit' => $reference->unit,
            'scale_factor' => $target !== null
                ? $this->products->referenceScaleFactor($reference, $target)
                : (float) ($reference->quantity ?? 1),
            'name' => $target?->name,
            'referenced_recipe' => $target !== null
                ? ['id' => $target->id, 'name' => $target->name]
                : null,
            'can_enter' => $target !== null,
        ];
    }
}
