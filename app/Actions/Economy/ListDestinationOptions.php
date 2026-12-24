<?php

namespace App\Actions\Economy;

use App\Models\Household;
use App\Models\User;
use App\Support\HouseholdAccess;
use Illuminate\Support\Collection;

/**
 * Builds the destination selector options for economic transaction forms.
 */
final class ListDestinationOptions
{
    /**
     * List the destinations available to a user in the requested context.
     *
     * A household context only exposes that household, while the personal context exposes the
     * personal destination plus every household where the user may write economy data.
     *
     * @param  User  $user  The user whose destinations are resolved.
     * @param  Household|null  $household  The routed household context, or null for the personal context.
     * @return list<array{id: string, name: string, type: string, locked: bool}> The serialized destinations.
     */
    public function execute(User $user, ?Household $household = null): array
    {
        if ($household !== null) {
            return [[
                'id' => $household->id,
                'name' => $household->name,
                'type' => 'household',
                'locked' => true,
            ]];
        }

        $destinations = [[
            'id' => 'personal',
            'name' => __('app.economy.destinations.personal'),
            'type' => 'personal',
            'locked' => false,
        ]];

        $householdIds = app(HouseholdAccess::class)->householdIds($user, 'economy', true);

        if ($householdIds !== []) {
            /** @var Collection<int, Household> $households */
            $households = Household::query()
                ->whereIn('id', $householdIds)
                ->orderBy('name')
                ->get();

            foreach ($households as $destination) {
                $destinations[] = [
                    'id' => $destination->id,
                    'name' => $destination->name,
                    'type' => 'household',
                    'locked' => false,
                ];
            }
        }

        return $destinations;
    }
}
