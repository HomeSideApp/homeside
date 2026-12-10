<?php

namespace App\Services\Sync\Streams;

use App\Http\Resources\Economy\EconomicTransactionResource;
use App\Models\EconomicTransaction;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The `economy_transactions` bucket: the caller's own transactions inside the
 * households they still belong to, plus the shared transactions they take part in.
 */
final class EconomicTransactionStream extends CallerScopedStream
{
    public function __construct(HouseholdAccess $householdAccess)
    {
        parent::__construct(EconomicTransaction::class, $householdAccess);
    }

    public function name(): string
    {
        return 'economy_transactions';
    }

    public function resource($model, Request $request): mixed
    {
        return EconomicTransactionResource::make($model)->resolve($request);
    }

    protected function applyVisibility(Builder $query): void
    {
        $user = $this->caller();

        if (! $user instanceof User) {
            $query->whereRaw('1 = 0');

            return;
        }

        $economyHouseholdIds = $this->householdAccess->householdIds($user, 'economy');
        $membershipIds = $this->householdAccess->memberships($user)
            ->whereIn('household_id', $economyHouseholdIds)
            ->pluck('id')
            ->all();

        $userId = $user->id;

        $query->where(function (Builder $nested) use ($userId, $economyHouseholdIds, $membershipIds): void {
            $nested->where(function (Builder $owned) use ($userId, $economyHouseholdIds): void {
                $owned->where('created_by', $userId)
                    ->where(function (Builder $scope) use ($economyHouseholdIds): void {
                        $scope->whereNull('household_id')->orWhereIn('household_id', $economyHouseholdIds);
                    });
            })->orWhereHas(
                'participants',
                fn (Builder $participants) => $participants->whereIn('household_member_id', $membershipIds),
            );
        });
    }

    protected function page(array $after, int $limit): Builder
    {
        return parent::page($after, $limit)->with('creator');
    }
}
