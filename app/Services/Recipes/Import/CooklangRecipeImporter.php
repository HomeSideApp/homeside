<?php

namespace App\Services\Recipes\Import;

use App\Data\Recipes\RecipeData;
use App\Data\Recipes\RecipeImportResult;
use App\Models\Product;
use App\Services\Recipes\Importer\RecipeImporter;
use App\Services\Recipes\IngredientMatcher;
use HomeSide\RecipeFormats\Cooklang\Extractor;
use Illuminate\Support\Collection;

/**
 * Importa un documento Cooklang: el paquete extrae la forma canónica y acá se
 * arma lo que el app guarda.
 *
 * Lo que queda de este lado es lo que depende del app: la búsqueda del producto
 * del hogar para cada ingrediente y el `source_type`. El texto de los pasos no
 * se toca: es lo que el usuario edita y lo que el render decora.
 */
class CooklangRecipeImporter implements RecipeImporter
{
    public function __construct(
        private readonly Extractor $extractor,
        private readonly RecipeDraftMapper $mapper,
        private readonly IngredientMatcher $matcher,
    ) {}

    /**
     * @param  string|array<string, mixed>  $content
     * @param  Collection<int, Product>|null  $products  Pre-loaded products for matching
     */
    public function import(string|array $content, ?Collection $products = null): RecipeImportResult
    {
        $draft = $this->extractor->extract(is_string($content) ? $content : '');

        $data = $this->mapper->toRecipeData($draft, 'cooklang');

        // Match ingredients against the product catalog
        $products ??= $this->matcher->productsForMatching();
        $candidates = $this->matcher->matchMany(
            array_map(static fn (array $ing): string => (string) ($ing['name'] ?? ''), $data['ingredients']),
            $products,
        );

        return new RecipeImportResult(
            recipe: RecipeData::fromArray($data),
            warnings: [],
            source: 'cooklang',
            candidates: $candidates,
        );
    }
}
