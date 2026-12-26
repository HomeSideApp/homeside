<?php

namespace App\Actions\Inventory;

use App\Models\Household;
use App\Models\InventoryCategory;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lists the inventory categories of a household with their usage counts.
 */
final class ListInventoryCategories
{
    public function __construct(private readonly InventoryGuard $guard) {}

    /** @return Collection<int, InventoryCategory> */
    public function execute(Household|string $household, ?User $actor = null): Collection
    {
        $householdModel = $this->guard->resolveHousehold($household);
        if ($actor !== null) {
            $this->guard->assertRead($actor, $householdModel);
        }

        return InventoryCategory::query()
            ->forHousehold($householdModel->id)
            ->ordered()
            ->withCount('items')
            ->get();
    }

    /**
     * Paginate the household categories with optional name/slug/kind search.
     *
     * @return LengthAwarePaginator<int, InventoryCategory>
     */
    public function paginate(
        Household|string $household,
        ?User $actor = null,
        string $search = '',
        int $perPage = 10,
        int $page = 1,
    ): LengthAwarePaginator {
        $householdModel = $this->guard->resolveHousehold($household);
        if ($actor !== null) {
            $this->guard->assertRead($actor, $householdModel);
        }

        $query = InventoryCategory::query()
            ->forHousehold($householdModel->id)
            ->withCount('items');

        $search = trim($search);
        if ($search !== '') {
            $needle = '%'.$search.'%';
            $query->where(function (Builder $nested) use ($needle): void {
                $nested->where('name', 'like', $needle)
                    ->orWhere('slug', 'like', $needle)
                    ->orWhere('kind', 'like', $needle);
            });
        }

        return $query
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(max(1, min(100, $perPage)), ['*'], 'page', max(1, $page))
            ->withQueryString();
    }
}
