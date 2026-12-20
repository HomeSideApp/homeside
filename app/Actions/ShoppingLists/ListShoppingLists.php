<?php

namespace App\Actions\ShoppingLists;

use App\Models\ShoppingList;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lists the shopping lists accessible to a user.
 */
final class ListShoppingLists
{
    /**
     * @param  array{search?: string|null, scope?: string|null, household?: string|null}  $filters
     * @return Collection<int, ShoppingList>
     */
    public function execute(User $user, array $filters = []): Collection
    {
        $query = ShoppingList::query()
            ->with([
                'creator:id,name',
                'household' => fn ($householdQuery) => $householdQuery
                    ->select(['id', 'name', 'color', 'image_url'])
                    ->withCount('members'),
            ])
            ->withCount([
                'items',
                'items as pending_items_count' => fn (Builder $itemsQuery): Builder => $itemsQuery
                    ->where('is_checked', false),
            ]);

        $query->where(function (Builder $accessibleQuery) use ($user): void {
            $accessibleQuery->where(function (Builder $personalQuery) use ($user): void {
                $personalQuery
                    ->whereNull('household_id')
                    ->where('created_by', $user->id);
            });

            if ($user->households_enabled) {
                $accessibleQuery->orWhere(function (Builder $householdQuery) use ($user): void {
                    $householdQuery
                        ->whereNotNull('household_id')
                        ->whereIn('household_id', app(HouseholdAccess::class)->householdIds($user, 'shopping_lists'))
                        ->whereHas('household.modules', fn (Builder $modulesQuery): Builder => $modulesQuery
                            ->where('module', 'shopping_lists')
                            ->where('enabled', true));
                });
            }
        });

        $scope = $filters['scope'] ?? null;

        if ($scope === 'personal') {
            $query->whereNull('household_id');
        } elseif ($scope === 'household') {
            $query->whereNotNull('household_id');
        }

        if ($householdId = $filters['household'] ?? null) {
            $query->where('household_id', $householdId);
        }

        if ($search = $filters['search'] ?? null) {
            $query->where('name', 'like', "%{$search}%");
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->each(function (ShoppingList $list): void {
                $list->setAttribute(
                    'cover_image_url',
                    is_string($list->cover_image) && $list->cover_image !== ''
                        ? ($list->household_id !== null
                            ? route('households.lists.cover', ['household' => $list->household_id, 'list' => $list->id])
                            : route('lists.cover', ['list' => $list->id]))
                        : null,
                );
            });
    }
}
