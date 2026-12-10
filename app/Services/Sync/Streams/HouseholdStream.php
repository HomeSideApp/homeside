<?php

namespace App\Services\Sync\Streams;

use App\Http\Resources\Households\HouseholdResource;
use App\Models\Household;
use App\Support\HouseholdAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The `households` bucket: the households the caller currently belongs to.
 *
 * A caller with household features disabled sees no household at all, which is
 * the same visibility every other household read enforces.
 */
final class HouseholdStream extends CallerScopedStream
{
    public function __construct(HouseholdAccess $householdAccess)
    {
        parent::__construct(Household::class, $householdAccess);
    }

    public function name(): string
    {
        return 'households';
    }

    public function resource($model, Request $request): mixed
    {
        return HouseholdResource::make($model)->resolve($request);
    }

    protected function applyVisibility(Builder $query): void
    {
        $query->whereIn('id', $this->visibleHouseholdIds());
    }

    /**
     * The households the caller currently belongs to.
     *
     * @return array<int, string> The visible household identifiers.
     */
    private function visibleHouseholdIds(): array
    {
        $user = $this->caller();

        if ($user === null || ! $user->households_enabled) {
            return [];
        }

        return $user->householdMemberships()->pluck('household_id')->all();
    }
}
