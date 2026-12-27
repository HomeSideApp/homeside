<?php

namespace App\Actions\Inventory;

use App\Models\InventoryCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lists the platform-level inventory categories with their usage counts.
 */
final class ListInventoryCategories
{
    /** @return Collection<int, InventoryCategory> */
    public function execute(): Collection
    {
        return InventoryCategory::query()
            ->ordered()
            ->withCount('items')
            ->get();
    }

    /**
     * Paginate the global categories with optional localized name/slug/kind search.
     *
     * @return LengthAwarePaginator<int, InventoryCategory>
     */
    public function paginate(
        string $search = '',
        int $perPage = 10,
        int $page = 1,
    ): LengthAwarePaginator {
        $query = InventoryCategory::query()->withCount('items');

        $search = trim($search);
        if ($search !== '') {
            $needle = '%'.$search.'%';
            $matchingKeys = $this->matchingDefaultTranslationKeys($search);
            $query->where(function (Builder $nested) use ($needle, $matchingKeys): void {
                $nested->where('name', 'like', $needle)
                    ->orWhere('slug', 'like', $needle)
                    ->orWhere('kind', 'like', $needle)
                    ->orWhere('translation_key', 'like', $needle);
                if ($matchingKeys !== []) {
                    $nested->orWhereIn('translation_key', $matchingKeys);
                }
            });
        }

        return $query
            ->orderBy('sort_order')
            ->orderByRaw('LOWER(COALESCE(name, translation_key))')
            ->paginate(max(1, min(100, $perPage)), ['*'], 'page', max(1, $page))
            ->withQueryString();
    }

    /**
     * @return list<string>
     */
    private function matchingDefaultTranslationKeys(string $search): array
    {
        $locale = app()->getLocale();
        $needle = mb_strtolower($search);
        $matches = [];

        /** @var array<string, mixed> $translations */
        $translations = require lang_path($locale.'/inventory.php');
        $defaultNames = $translations['default_categories'] ?? [];
        if (! is_array($defaultNames)) {
            return [];
        }

        foreach ($defaultNames as $key => $translatedName) {
            if (is_string($key) && is_string($translatedName) && str_contains(mb_strtolower($translatedName), $needle)) {
                $matches[] = $key;
            }
        }

        return $matches;
    }
}
