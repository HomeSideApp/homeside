<?php

namespace App\Actions\Inventory;

use App\Models\Household;
use App\Models\InventoryActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes an immutable entry into the inventory activity log.
 */
final class LogInventoryActivity
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function execute(
        Household|string $household,
        ?Model $subject,
        string $type,
        ?User $actor = null,
        ?string $description = null,
        array $meta = [],
    ): InventoryActivityLog {
        $householdId = $household instanceof Household ? $household->id : $household;

        return InventoryActivityLog::query()->create([
            'household_id' => $householdId,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'actor_id' => $actor?->id,
            'type' => $type,
            'description' => $description,
            'meta' => $meta === [] ? null : $meta,
        ]);
    }
}
