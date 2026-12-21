<?php

namespace App\Data\Recipes;

final readonly class RecipeStepData
{
    /**
     * @param  array<string>  $ingredients  Array de client_ids
     * @param  array<RecipeCookwareData>  $cookware
     * @param  array<RecipeTimerData>  $timers
     * @param  array<int, string>  $reference_recipe_ids  Recetas enlazadas por orden de aparición en la descripción
     * @param  array<int, string>  $images  Rutas almacenadas o URLs externas de las imágenes del paso
     */
    public function __construct(
        public ?string $id,
        public ?string $client_id,
        public string $description,
        public ?string $image_path,
        public ?string $section_id,
        public array $ingredients,
        public array $cookware,
        public array $timers,
        public int $order,
        public ?string $image_url = null,
        public array $reference_recipe_ids = [],
        public array $images = [],
    ) {}

    /**
     * @param  array<string, mixed>  $step
     */
    public static function fromArray(array $step): self
    {
        $timers = [];
        if (! empty($step['timers'])) {
            foreach ($step['timers'] as $timer) {
                $timers[] = new RecipeTimerData(
                    id: $timer['id'] ?? null,
                    client_id: $timer['client_id'] ?? null,
                    name: $timer['name'] ?? null,
                    duration_seconds: $timer['duration_seconds'] ?? 0,
                    order: $timer['order'] ?? 0,
                );
            }
        }

        $images = self::normalizeImages($step['images'] ?? []);
        $imagePath = $step['image_path'] ?? null;

        if ($images === [] && is_string($imagePath) && $imagePath !== '') {
            $images = [$imagePath];
        }

        if (! is_string($imagePath) || $imagePath === '') {
            $imagePath = $images[0] ?? null;
        }

        return new self(
            id: $step['id'] ?? null,
            client_id: $step['client_id'] ?? null,
            description: $step['description'],
            image_path: $imagePath,
            section_id: $step['section_id'] ?? null,
            ingredients: $step['ingredients'] ?? [],
            cookware: $step['cookware'] ?? [],
            timers: $timers,
            order: $step['order'] ?? 0,
            image_url: $step['image_url'] ?? null,
            reference_recipe_ids: $step['reference_recipe_ids'] ?? [],
            images: $images,
        );
    }

    /**
     * @return array<int, string>
     */
    private static function normalizeImages(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $images = [];

        foreach ($raw as $item) {
            if (is_string($item)) {
                if ($item !== '') {
                    $images[] = $item;
                }

                continue;
            }

            if (is_array($item)) {
                $candidate = $item['path'] ?? $item['image_path'] ?? $item['image_url'] ?? null;

                if (is_string($candidate) && $candidate !== '') {
                    $images[] = $candidate;
                }
            }
        }

        return $images;
    }
}
