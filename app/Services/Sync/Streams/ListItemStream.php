<?php

namespace App\Services\Sync\Streams;

use App\Http\Resources\ShoppingLists\ListItemResource;
use App\Models\ListItem;
use App\Models\ShoppingList;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The `list_items` bucket: the items of every list the caller may read.
 */
final class ListItemStream extends CallerScopedStream
{
    /**
     * Whether the parent-list subquery resolves tombstoned lists too.
     */
    private bool $includeTrashedLists = false;

    public function __construct(HouseholdAccess $householdAccess)
    {
        parent::__construct(ListItem::class, $householdAccess);
    }

    public function name(): string
    {
        return 'list_items';
    }

    public function resource($model, Request $request): mixed
    {
        return ListItemResource::make($model)->resolve($request);
    }

    /**
     * Items of a tombstoned list are tombstoned too, so the deleted stream must
     * resolve the parent list without the soft-delete scope; otherwise a cascaded
     * deletion would never be reported.
     */
    public function deletedQuery(array $after, int $limit): iterable
    {
        $this->includeTrashedLists = true;

        try {
            return parent::deletedQuery($after, $limit);
        } finally {
            $this->includeTrashedLists = false;
        }
    }

    protected function applyVisibility(Builder $query): void
    {
        $user = $this->caller();

        if (! $user instanceof User) {
            $query->whereRaw('1 = 0');

            return;
        }

        $listIds = ShoppingList::query()->select('id');

        if ($this->includeTrashedLists) {
            $listIds->withTrashed();
        }

        $this->restrictToListVisibility($listIds, $user);

        $query->whereIn('list_id', $listIds);
    }

    /**
     * A device that reads offline has nowhere else to get the product name, icon
     * or category colour from: the client mirror is fed by this delta alone, and
     * `ListItemResource` omits any relation that is not loaded. Without this, a
     * synced item renders with the placeholder name and no icon, wiping what the
     * create response had already handed over.
     */
    protected function page(array $after, int $limit): Builder
    {
        return parent::page($after, $limit)->with(['product.category', 'store', 'category']);
    }
}
