<?php

namespace App\Http\Controllers\Web;

use App\Actions\Recipes\CreateRecipe;
use App\Actions\Recipes\PreviewJsonLdRecipeImport;
use App\Data\Recipes\CreateRecipeData;
use App\Data\Recipes\RecipeImportResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\PreviewCooklangRecipeRequest;
use App\Http\Requests\PreviewJsonLdRecipeRequest;
use App\Http\Requests\ReviewCooklangRecipeRequest;
use App\Models\Product;
use App\Services\Recipes\Import\CooklangRecipeImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

final class RecipeImportController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('recipes/Import');
    }

    public function previewJsonLd(PreviewJsonLdRecipeRequest $request, PreviewJsonLdRecipeImport $import): JsonResponse
    {
        $url = $request->input('url');
        $jsonLd = $request->input('json_ld');
        $outcome = is_string($jsonLd) && trim($jsonLd) !== ''
            ? $import->executeJsonLd($jsonLd)
            : $import->execute((string) $url);

        if ($outcome['error'] !== null) {
            Log::warning('RecipeImport: JSON-LD preview failed', [
                'url' => $url,
                'error' => $outcome['error'],
            ]);

            return response()->json([
                'data' => [
                    'recipe' => null,
                    'warnings' => [],
                    'matches' => [],
                ],
                'error' => $outcome['error'],
            ], 422);
        }

        $result = $outcome['result'];

        if (! $result instanceof RecipeImportResult) {
            return response()->json([
                'data' => [
                    'recipe' => null,
                    'warnings' => [],
                    'matches' => [],
                ],
                'error' => 'No se pudo procesar la receta.',
            ], 422);
        }

        return $this->previewResponse($result);
    }

    public function previewCooklang(PreviewCooklangRecipeRequest $request, CooklangRecipeImporter $importer): JsonResponse
    {
        $content = $request->input('cooklang');
        $result = $importer->import($content);

        return $this->previewResponse($result);
    }

    public function review(
        ReviewCooklangRecipeRequest $request,
        CreateRecipe $action,
    ): RedirectResponse {
        $rawRecipe = $request->input('recipe');
        $recipeData = is_string($rawRecipe)
            ? json_decode($rawRecipe, true, 512, JSON_THROW_ON_ERROR)
            : $rawRecipe;

        abort_unless(is_array($recipeData), 422);

        $recipe = $action->execute(
            CreateRecipeData::fromArray($this->sanitizeImportedRecipe($recipeData)),
            $this->authenticatedUser($request),
        );

        return redirect()->route('recipes.show', $recipe)
            ->with('toast', ['type' => 'success', 'message' => 'Receta importada correctamente.']);
    }

    private function previewResponse(RecipeImportResult $result): JsonResponse
    {
        return response()->json([
            'data' => [
                'recipe' => $this->previewRecipe($result),
                'warnings' => array_map(
                    fn ($warning): array => [
                        'code' => $warning->code,
                        'message' => $warning->message,
                        'level' => $warning->level,
                    ],
                    $result->warnings,
                ),
                'matches' => $result->candidates,
                'source' => $result->source,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function previewRecipe(RecipeImportResult $result): array
    {
        $recipe = $result->recipe->toArray();

        $candidatesByName = [];
        foreach ($result->candidates as $candidate) {
            $key = mb_strtolower($candidate['ingredient']);
            if ($key !== '') {
                $candidatesByName[$key] = $candidate;
            }
        }

        $recipe['ingredients'] = array_map(function (array $ingredient) use ($candidatesByName): array {
            $name = mb_strtolower((string) ($ingredient['name'] ?? ''));
            $candidate = $candidatesByName[$name] ?? null;
            $matched = $candidate !== null && ! empty($candidate['product_id']);

            $ingredient['matched'] = $matched;
            $ingredient['match_status'] = $matched ? 'matched' : 'new';
            $ingredient['product_id'] = $matched ? $candidate['product_id'] : null;
            $ingredient['product_name'] = $matched ? ($candidate['product_name'] ?? null) : null;

            return $ingredient;
        }, $recipe['ingredients'] ?? []);

        $sections = $recipe['sections'] ?? [];
        $sectionNames = [];
        foreach ($sections as $section) {
            $sectionNames[(string) ($section['client_id'] ?? '')] = $section['name'] ?? null;
        }

        $recipe['steps'] = array_map(function (array $step) use ($sectionNames): array {
            $sectionId = $step['section_id'] ?? null;
            $step['section_name'] = is_string($sectionId) && $sectionId !== ''
                ? ($sectionNames[$sectionId] ?? null)
                : null;

            return $step;
        }, $recipe['steps'] ?? []);

        $steps = $recipe['steps'];
        $groups = [];

        foreach ($sections as $section) {
            $sectionId = $section['client_id'] ?? null;
            $groups[] = [
                'section_id' => $sectionId,
                'name' => $section['name'] ?? null,
                'order' => $section['order'] ?? null,
                'steps' => array_values(array_filter(
                    $steps,
                    fn (array $step): bool => ($step['section_id'] ?? null) === $sectionId,
                )),
            ];
        }

        $unscopedSteps = array_values(array_filter(
            $steps,
            fn (array $step): bool => ($step['section_id'] ?? null) === null,
        ));

        if ($groups === [] || $unscopedSteps !== []) {
            $groups[] = [
                'section_id' => null,
                'name' => null,
                'order' => count($groups) + 1,
                'steps' => $unscopedSteps,
            ];
        }

        $recipe['step_groups'] = $groups;

        return $recipe;
    }

    /**
     * Keep only ingredient product ids that still exist before creating the
     * imported recipe.
     *
     * @param  array<string, mixed>  $recipeData
     * @return array<string, mixed>
     */
    private function sanitizeImportedRecipe(array $recipeData): array
    {
        $ingredients = is_array($recipeData['ingredients'] ?? null) ? $recipeData['ingredients'] : [];

        $productIds = collect($ingredients)
            ->pluck('product_id')
            ->filter(fn (mixed $id): bool => is_string($id) && $id !== '')
            ->unique()
            ->values()
            ->all();

        $existingProductIds = $productIds === []
            ? []
            : Product::query()->whereIn('id', $productIds)->pluck('id')->all();

        $recipeData['ingredients'] = array_map(function (array $ingredient) use ($existingProductIds): array {
            $productId = $ingredient['product_id'] ?? null;
            $ingredient['product_id'] = is_string($productId) && in_array($productId, $existingProductIds, true)
                ? $productId
                : null;

            return $ingredient;
        }, $ingredients);

        unset($recipeData['step_groups'], $recipeData['match_status'], $recipeData['matched']);

        return $recipeData;
    }
}
