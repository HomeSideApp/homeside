<?php

namespace App\Actions\Inventory;

use App\Models\Household;
use App\Models\InventoryLocation;
use App\Models\User;
use App\Services\Inventory\InventoryGuard;
use App\Services\Inventory\InventoryLocationStats;
use Illuminate\Database\Eloquent\Collection;

/**
 * Builds the nested storage-location tree with occupancy and breadcrumb metadata.
 */
final class ListInventoryLocations
{
    public function __construct(
        private readonly InventoryGuard $guard,
        private readonly InventoryLocationStats $stats,
    ) {}

    /** @return Collection<int, InventoryLocation> */
    public function execute(Household|string $household, ?User $actor = null): Collection
    {
        $householdModel = $this->guard->resolveHousehold($household);
        if ($actor !== null) {
            $this->guard->assertRead($actor, $householdModel);
        }

        $locations = InventoryLocation::query()
            ->where('household_id', $householdModel->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->with(['lots' => fn ($query) => $query->where('quantity', '>', 0)->with('item'), 'units.item'])
            ->get();

        $byId = $locations->keyBy('id');
        $childrenByParent = $locations->groupBy(fn (InventoryLocation $location): string => $location->parent_id ?? '__root__');

        foreach ($locations as $location) {
            $stats = $this->stats->forLocation($location);
            $location->setAttribute('inventory_stats', $stats);
            $location->setAttribute('occupancy', $stats['occupancy']);
            $location->setAttribute('occupancy_percentage', $stats['occupancy_percentage']);
            $location->setAttribute('items_count', $stats['items_count']);
            $location->setAttribute('lots_count', $stats['lots_count']);
            $location->setAttribute('units_count', $stats['units_count']);
            $location->setAttribute('children_count', $childrenByParent->get($location->id, collect())->count());
            $breadcrumb = $this->breadcrumb($location, $byId);
            $location->setAttribute('breadcrumb', $breadcrumb);
            $location->setAttribute('breadcrumb_names', array_column($breadcrumb, 'name'));
            $location->setAttribute('contents', $stats['contents']);
        }

        foreach ($byId as $id => $location) {
            $children = new Collection;
            foreach ($childrenByParent->get($id, collect()) as $child) {
                if ($child instanceof InventoryLocation) {
                    $children->push($child);
                }
            }
            $location->setRelation('children', $children);
        }

        $roots = new Collection;
        foreach ($childrenByParent->get('__root__', collect()) as $root) {
            if ($root instanceof InventoryLocation) {
                $roots->push($root);
            }
        }

        return $roots;
    }

    /**
     * @param  \Illuminate\Support\Collection<string, InventoryLocation>  $byId
     * @return list<array{id: string, name: string}>
     */
    private function breadcrumb(InventoryLocation $location, \Illuminate\Support\Collection $byId): array
    {
        $ids = [];
        if (is_string($location->path) && $location->path !== '') {
            $ids = array_values(array_filter(explode('/', $location->path)));
        }

        if ($ids === []) {
            $ids = [$location->id];
        }

        $breadcrumb = [];
        foreach ($ids as $id) {
            $ancestor = $byId->get($id);
            if ($ancestor !== null) {
                $breadcrumb[] = ['id' => $ancestor->id, 'name' => $ancestor->name];
            }
        }

        if ($breadcrumb === [] || end($breadcrumb)['id'] !== $location->id) {
            $breadcrumb[] = ['id' => $location->id, 'name' => $location->name];
        }

        return $breadcrumb;
    }
}
