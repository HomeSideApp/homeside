<?php

namespace App\Services\Recipes\Import;

use HomeSide\RecipeFormats\Cooklang\Parser;
use HomeSide\RecipeFormats\Cookware;
use HomeSide\RecipeFormats\Ingredient;
use HomeSide\RecipeFormats\RecipeDraft;
use HomeSide\RecipeFormats\Step;
use Illuminate\Support\Str;

/**
 * Traduce la forma canónica del paquete a la que entiende `RecipeData`.
 *
 * Los dos importadores tenían su propia copia de este armado (ids de cliente,
 * orden, secciones, referencias de paso a ingrediente), y era el lugar donde los
 * dos formatos se desincronizaban. Acá el formato ya no importa: entra un
 * `RecipeDraft` y sale el array del app.
 *
 * Lo que sigue siendo del app y no entra acá: buscar el producto del hogar para
 * cada ingrediente, decidir el `source_type` y armar los avisos con palabras.
 */
final class RecipeDraftMapper
{
    public const DEFAULT_NAME = 'Receta importada';

    /**
     * @return array<string, mixed>
     */
    public function toRecipeData(RecipeDraft $draft, string $sourceType): array
    {
        $sections = [];
        $sectionIds = [];

        foreach ($this->sectionNames($draft) as $name) {
            $clientId = (string) Str::uuid();
            $sectionIds[$name] = $clientId;
            $sections[] = [
                'id' => null,
                'client_id' => $clientId,
                'name' => $name,
                'order' => count($sections) + 1,
            ];
        }

        $ingredientIds = [];
        $ingredients = [];

        foreach ($draft->ingredients as $index => $ingredient) {
            $clientId = (string) Str::uuid();
            $ingredientIds[mb_strtolower($ingredient->name)] = $clientId;
            $ingredients[] = $this->ingredient($ingredient, $clientId, $index + 1);
        }

        $cookwareIds = [];
        $cookware = [];

        foreach ($draft->cookware as $index => $item) {
            $clientId = (string) Str::uuid();
            $cookwareIds[mb_strtolower($item->name)] = $clientId;
            $cookware[] = $this->cookware($item, $clientId, $index + 1);
        }

        $steps = [];

        foreach ($draft->steps as $index => $step) {
            $steps[] = $this->step($step, $sectionIds, $ingredientIds, $cookwareIds, $index + 1);
        }

        return [
            'name' => $draft->name !== '' ? $draft->name : self::DEFAULT_NAME,
            'description' => $draft->description,
            'servings' => $draft->servings,
            'yield_text' => $draft->yieldText,
            'prep_time_seconds' => $draft->prepSeconds,
            'cook_time_seconds' => $draft->cookSeconds,
            'total_time_seconds' => $draft->totalSeconds,
            'difficulty' => $draft->difficulty,
            'cuisine' => $draft->cuisine,
            'locale' => $draft->locale,
            'author' => $draft->author,
            'source_url' => $draft->sourceUrl,
            'source_name' => null,
            'source_type' => $sourceType,
            'cover_image_path' => $draft->imageUrl,
            'cooking_method' => null,
            'recipe_category' => null,
            'collection_path' => $draft->collectionPath,
            'suitable_for_diet' => $draft->suitableForDiet === [] ? null : $draft->suitableForDiet,
            'tags' => $draft->tags,
            'sections' => $sections,
            'ingredients' => $ingredients,
            'steps' => $steps,
            'cookware' => $cookware,
            'supplies' => [],
            'notes' => $draft->notes,
        ];
    }

    /**
     * Los nombres de sección en el orden en que aparecen: los que el formato
     * declaró y los que los pasos usan, sin repetir.
     *
     * @return list<string>
     */
    private function sectionNames(RecipeDraft $draft): array
    {
        $names = [];

        foreach ($draft->sections as $name) {
            $names[$name] = true;
        }

        foreach ($draft->steps as $step) {
            if ($step->section !== null) {
                $names[$step->section] = true;
            }
        }

        return array_keys($names);
    }

    /** @return array<string, mixed> */
    private function ingredient(Ingredient $ingredient, string $clientId, int $order): array
    {
        return [
            'id' => null,
            'client_id' => $clientId,
            'name' => $ingredient->name,
            'product_id' => null,
            'quantity' => $ingredient->quantity,
            'quantity_text' => $ingredient->quantityText,
            'unit' => $ingredient->unit,
            'preparation' => $ingredient->preparation,
            'notes' => null,
            'optional' => $ingredient->optional,
            'section_id' => null,
            'order' => $order,
        ];
    }

    /** @return array<string, mixed> */
    private function cookware(Cookware $cookware, string $clientId, int $order): array
    {
        return [
            'id' => null,
            'client_id' => $clientId,
            'name' => $cookware->name,
            'type' => 'tool',
            'quantity' => $cookware->quantity !== null ? (int) $cookware->quantity : null,
            'quantity_text' => null,
            'unit' => $cookware->unit,
            'section_id' => null,
            'order' => $order,
        ];
    }

    /**
     * Un paso enlaza sus ingredientes, utensilios y timers por id de cliente: el
     * texto del paso puede nombrarlos y el formulario los muestra como chips.
     * Las referencias salen del propio texto, con el parser del paquete: un
     * formato que no use Cooklang simplemente no encuentra ninguna.
     *
     * @param  array<string, string>  $sectionIds
     * @param  array<string, string>  $ingredientIds
     * @param  array<string, string>  $cookwareIds
     * @return array<string, mixed>
     */
    private function step(Step $step, array $sectionIds, array $ingredientIds, array $cookwareIds, int $order): array
    {
        $ingredients = [];
        $cookware = [];
        $timers = [];
        $timerOrder = 1;

        foreach ($step->timers as $timer) {
            $timers[] = ['name' => $timer->name, 'seconds' => $timer->seconds, 'order' => $timerOrder++];
        }

        $fromText = $timers === [];

        foreach ((new Parser)->parseSegments($step->description) as $segment) {
            $key = mb_strtolower($segment['content']);

            if ($segment['type'] === 'ingredient' && isset($ingredientIds[$key])) {
                $ingredients[$ingredientIds[$key]] = true;
            }

            if ($segment['type'] === 'cookware' && isset($cookwareIds[$key])) {
                $cookware[$cookwareIds[$key]] = true;
            }

            if ($segment['type'] === 'timer' && $fromText) {
                $timers[] = [
                    'name' => $segment['content'] !== '' ? $segment['content'] : null,
                    'seconds' => $segment['duration_seconds'],
                    'order' => $timerOrder++,
                ];
            }
        }

        return [
            'id' => null,
            'client_id' => null,
            'description' => $step->description,
            'image_path' => $step->images[0] ?? null,
            'images' => $step->images,
            'section_id' => $step->section !== null ? ($sectionIds[$step->section] ?? null) : null,
            'ingredients' => array_keys($ingredients),
            'cookware' => array_keys($cookware),
            'timers' => array_map(
                static fn (array $timer): array => [
                    'id' => null,
                    'client_id' => (string) Str::uuid(),
                    'name' => $timer['name'],
                    'duration_seconds' => $timer['seconds'],
                    'order' => $timer['order'],
                ],
                $timers,
            ),
            'order' => $order,
        ];
    }
}
