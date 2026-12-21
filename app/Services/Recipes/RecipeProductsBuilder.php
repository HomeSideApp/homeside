<?php

namespace App\Services\Recipes;

use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\RecipeReference;

/**
 * Builds the flattened and grouped product lines of a recipe, including the
 * lines contributed by its linked subrecipes with their reference scaling.
 */
final class RecipeProductsBuilder
{
    /**
     * Build the products panel of a recipe scaled by the given factor.
     *
     * @return array{
     *     count: int,
     *     includes_subrecipe: bool,
     *     items: list<array<string, mixed>>,
     *     groups: list<array<string, mixed>>,
     *     all: list<array<string, mixed>>
     * }
     */
    public function panel(Recipe $recipe, float $factor = 1.0): array
    {
        $recipe->loadMissing([
            'ingredients.product',
            'references.referencedRecipe.ingredients.product',
        ]);

        $ownItems = $this->ingredientRows(
            $recipe,
            $factor,
            '',
            null,
            null,
            null,
            [$recipe->id => true],
            includeChildReferences: false,
        );

        $groups = [];
        $all = $ownItems;

        foreach ($recipe->references as $reference) {
            $referenced = $reference->referencedRecipe;

            if ($referenced === null) {
                continue;
            }

            $referenceFactor = $this->referenceScaleFactor($reference, $referenced);
            $outerQuantity = $reference->quantity !== null
                ? round((float) $reference->quantity * $factor, 2)
                : null;
            $scaleLabel = $this->scaleLabel($outerQuantity, $reference->unit);
            $prefix = 'ref:'.$reference->id.':';

            $groupItems = $this->ingredientRows(
                $referenced,
                $factor * $referenceFactor,
                $prefix,
                $referenced,
                $reference,
                $scaleLabel,
                [$recipe->id => true, $referenced->id => true],
            );

            $groups[] = [
                'recipe_id' => $referenced->id,
                'reference_id' => $reference->id,
                'name' => $referenced->name,
                'path' => $reference->path,
                'quantity' => $outerQuantity,
                'unit' => $reference->unit,
                'scale_label' => $scaleLabel,
                'label' => trim('De: '.$referenced->name.($scaleLabel !== null ? ' '.$scaleLabel : '')),
                'reference_factor' => $referenceFactor,
                'scale_factor' => $factor * $referenceFactor,
                'items' => $groupItems,
            ];

            $all = array_merge($all, $groupItems);
        }

        return [
            'count' => count($all),
            'includes_subrecipe' => $groups !== [],
            'items' => $ownItems,
            'groups' => $groups,
            'all' => $all,
        ];
    }

    /**
     * Flattened product rows of a recipe, including subrecipe lines.
     *
     * @return list<array<string, mixed>>
     */
    public function rows(Recipe $recipe, float $factor = 1.0): array
    {
        return $this->panel($recipe, $factor)['all'];
    }

    /**
     * Count the product lines of a recipe, including subrecipe lines.
     */
    public function count(Recipe $recipe): int
    {
        return $this->panel($recipe)['count'];
    }

    /**
     * Compute the scaling factor contributed by a subrecipe reference.
     */
    public function referenceScaleFactor(RecipeReference $reference, Recipe $referencedRecipe): float
    {
        $unit = mb_strtolower(trim((string) ($reference->unit ?? '')));

        if (in_array($unit, ['serving', 'servings', 'porción', 'porciones', 'ración', 'raciones'], true)) {
            if ((int) $referencedRecipe->servings <= 0) {
                return 1.0;
            }

            return ((float) ($reference->quantity ?? $referencedRecipe->servings))
                / (float) $referencedRecipe->servings;
        }

        return (float) ($reference->quantity ?? 1);
    }

    /**
     * Build the ingredient rows of a recipe and recurse into its references.
     *
     * @param  array<string, true>  $ancestors
     * @return list<array<string, mixed>>
     */
    private function ingredientRows(
        Recipe $recipe,
        float $factor,
        string $prefix,
        ?Recipe $sourceRecipe,
        ?RecipeReference $sourceReference,
        ?string $sourceScale,
        array $ancestors,
        bool $includeChildReferences = true,
    ): array {
        $recipe->loadMissing([
            'ingredients.product',
            'references.referencedRecipe.ingredients.product',
        ]);

        $rows = [];

        foreach ($recipe->ingredients as $ingredient) {
            $rows[] = $this->ingredientRow(
                $ingredient,
                $factor,
                $prefix,
                $sourceRecipe,
                $sourceReference,
                $sourceScale,
            );
        }

        if (! $includeChildReferences) {
            return $rows;
        }

        foreach ($recipe->references as $reference) {
            $referenced = $reference->referencedRecipe;

            if ($referenced === null || isset($ancestors[$referenced->id])) {
                continue;
            }

            $referenceFactor = $this->referenceScaleFactor($reference, $referenced);
            $outerQuantity = $reference->quantity !== null
                ? round((float) $reference->quantity * $factor, 2)
                : null;
            $scaleLabel = $this->scaleLabel($outerQuantity, $reference->unit);

            $rows = array_merge($rows, $this->ingredientRows(
                $referenced,
                $factor * $referenceFactor,
                $prefix.'ref:'.$reference->id.':',
                $referenced,
                $reference,
                $scaleLabel,
                $ancestors + [$referenced->id => true],
            ));
        }

        return $rows;
    }

    /**
     * Build one scaled ingredient row.
     *
     * @return array<string, mixed>
     */
    private function ingredientRow(
        RecipeIngredient $ingredient,
        float $factor,
        string $prefix,
        ?Recipe $sourceRecipe,
        ?RecipeReference $sourceReference,
        ?string $sourceScale,
    ): array {
        $quantity = $ingredient->quantity !== null
            ? round((float) $ingredient->quantity * $factor, 2)
            : null;

        return [
            'key' => $prefix.'ing:'.$ingredient->id,
            'ingredient_id' => $ingredient->id,
            'product_id' => $ingredient->product_id,
            'product_name' => $ingredient->product?->name,
            'custom_name' => $ingredient->product_id === null ? $ingredient->name : null,
            'name' => $ingredient->name,
            'quantity' => $quantity,
            'quantity_text' => $ingredient->quantity_text,
            'unit' => $ingredient->unit,
            'preparation' => $ingredient->preparation,
            'notes' => $ingredient->notes,
            'optional' => (bool) $ingredient->optional,
            'section_id' => $ingredient->section_id,
            'order' => (int) $ingredient->order,
            'source_recipe_id' => $sourceRecipe?->id,
            'source_recipe_name' => $sourceRecipe?->name,
            'source_reference_id' => $sourceReference?->id,
            'source_scale' => $sourceScale,
        ];
    }

    /**
     * Format a quantity and unit pair for a reference scale label.
     */
    private function scaleLabel(?float $quantity, ?string $unit): ?string
    {
        $parts = [];

        if ($quantity !== null) {
            $formatted = rtrim(rtrim(number_format($quantity, 2, '.', ''), '0'), '.');
            $parts[] = $formatted === '' ? '0' : $formatted;
        }

        if ($unit !== null && trim($unit) !== '') {
            $parts[] = trim($unit);
        }

        return $parts === [] ? null : implode(' ', $parts);
    }
}
