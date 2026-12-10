<?php

namespace App\Services\Sync\Streams;

use App\Http\Resources\ShoppingLists\ShoppingListResource;
use App\Models\ShoppingList;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The `lists` bucket: the caller's personal lists plus the household lists they
 * may read. Its tombstones are the same rows, deleted.
 */
final class ShoppingListStream extends CallerScopedStream
{
    public function __construct(HouseholdAccess $householdAccess)
    {
        parent::__construct(ShoppingList::class, $householdAccess);
    }

    public function name(): string
    {
        return 'lists';
    }

    public function resource($model, Request $request): mixed
    {
        return ShoppingListResource::make($model)->resolve($request);
    }

    protected function applyVisibility(Builder $query): void
    {
        $user = $this->caller();

        if ($user instanceof User) {
            $this->restrictToListVisibility($query, $user);

            return;
        }

        $query->whereRaw('1 = 0');
    }

    protected function page(array $after, int $limit): Builder
    {
        return parent::page($after, $limit)->with('household:id,name');
    }
}
