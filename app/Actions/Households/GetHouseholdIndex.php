<?php

namespace App\Actions\Households;

use App\Models\Household;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Loads the households shown on the index with their tags and summary stats.
 */
final class GetHouseholdIndex
{
    public function __construct(
        private ListHouseholds $listHouseholds,
        private GetHouseholdIndexStats $stats,
    ) {}

    /**
     * @param  User  $user  The user whose households are listed
     * @return Collection<int, Household>
     */
    public function execute(User $user): Collection
    {
        $households = $this->listHouseholds->execute($user);
        $stats = $this->stats->execute($households->pluck('id')->all());

        $households->load(['tags' => fn ($query) => $query->withTranslationData()]);

        foreach ($households as $household) {
            $household->setAttribute('index_stats', $stats[$household->id] ?? [
                'shopping_items' => 0,
                'recipes' => 0,
                'expenses_total' => 0.0,
            ]);
        }

        return $households;
    }
}
