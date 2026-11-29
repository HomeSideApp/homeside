<?php

namespace App\Services\Recipes\Import;

use App\Data\Recipes\RecipeData;
use App\Data\Recipes\RecipeImportResult;
use App\Data\Recipes\RecipeImportWarning;
use App\Models\Product;
use App\Services\Recipes\Importer\RecipeImporter;
use App\Services\Recipes\IngredientMatcher;
use HomeSide\RecipeFormats\JsonLd\RecipeExtractor;
use HomeSide\RecipeFormats\RecipeDraft;
use Illuminate\Support\Collection;

/**
 * Importa una receta schema.org: el paquete extrae la forma canónica y acá se
 * arma lo que el app guarda.
 *
 * Lo que queda de este lado es lo que depende del app: los avisos con palabras,
 * la búsqueda del producto del hogar para cada ingrediente y el `source_type`.
 */
class JsonLdRecipeImporter implements RecipeImporter
{
    public function __construct(
        private readonly RecipeExtractor $extractor,
        private readonly RecipeDraftMapper $mapper,
        private readonly IngredientMatcher $matcher,
    ) {}

    /**
     * Import a JSON-LD recipe array into RecipeData.
     *
     * @param  array<string, mixed>  $source
     * @param  Collection<int, Product>|null  $products  Pre-loaded products for matching
     * @return RecipeImportResult The RecipeImportResult value.
     */
    public function import(string|array $source, ?Collection $products = null): RecipeImportResult
    {
        /** @var array<string, mixed> $jsonLd */
        $jsonLd = (array) $source;

        $draft = $this->extractor->extract($jsonLd);

        $data = $this->mapper->toRecipeData($draft, 'jsonld');

        // Match ingredients against the product catalog
        $products ??= $this->matcher->productsForMatching();
        $candidates = $this->matcher->matchMany(
            array_map(static fn (array $ing): string => (string) ($ing['name'] ?? ''), $data['ingredients']),
            $products,
        );

        return new RecipeImportResult(
            recipe: RecipeData::fromArray($data),
            warnings: $this->warnings($draft, $jsonLd),
            source: 'jsonld',
            candidates: $candidates,
        );
    }

    /**
     * Los avisos conservan sus códigos y sus textos: el paquete informa qué no
     * pudo leer, y acá se arma la frase que ve el usuario (con el valor crudo,
     * que sólo este lado tiene).
     *
     * @param  array<string, mixed>  $jsonLd
     * @return array<int, RecipeImportWarning>
     */
    private function warnings(RecipeDraft $draft, array $jsonLd): array
    {
        $warnings = [];

        foreach ($draft->warnings as $code) {
            $warnings[] = match ($code) {
                RecipeExtractor::WARNING_INVALID_NAME => new RecipeImportWarning(
                    code: 'invalid_name',
                    message: 'Nombre de receta inválido.',
                    level: 'WARNING',
                ),
                RecipeExtractor::WARNING_INVALID_PREP_TIME => $this->durationWarning('prep_time', $jsonLd['prepTime'] ?? null),
                RecipeExtractor::WARNING_INVALID_COOK_TIME => $this->durationWarning('cook_time', $jsonLd['cookTime'] ?? null),
                RecipeExtractor::WARNING_INVALID_TOTAL_TIME => $this->durationWarning('total_time', $jsonLd['totalTime'] ?? null),
                default => new RecipeImportWarning(code: $code, message: $code, level: 'WARNING'),
            };
        }

        return $warnings;
    }

    private function durationWarning(string $code, mixed $value): RecipeImportWarning
    {
        return new RecipeImportWarning(
            code: "invalid_{$code}",
            message: 'Tiempo no válido: '.(is_string($value) ? $value : ''),
            level: 'WARNING',
        );
    }
}
