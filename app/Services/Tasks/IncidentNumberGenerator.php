<?php

namespace App\Services\Tasks;

use App\Models\Household;
use App\Models\Incident;

/**
 * Generates the per-household sequential incident number (INC-###).
 *
 * The household row is locked for the duration of the surrounding transaction,
 * serializing concurrent incident creation inside one household.
 */
final class IncidentNumberGenerator
{
    public function next(Household $household): string
    {
        Household::query()->whereKey($household->id)->lockForUpdate()->first();

        $max = 0;
        $numbers = Incident::query()
            ->where('household_id', $household->id)
            ->where('number', 'like', 'INC-%')
            ->pluck('number');
        foreach ($numbers as $number) {
            if (preg_match('/^INC-(\d+)$/', (string) $number, $matches) === 1) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return sprintf('INC-%03d', $max + 1);
    }
}
