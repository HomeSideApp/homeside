<?php

namespace App\Services\Inventory;

use App\Enums\Inventory\InventoryIntervalUnit;
use App\Enums\Inventory\InventoryMaintenanceFrequency;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Computes the next due timestamp for maintenance task presets and custom intervals.
 */
final class InventoryMaintenanceScheduler
{
    public function nextDue(
        CarbonInterface $from,
        InventoryMaintenanceFrequency $frequency,
        ?int $intervalValue = null,
        ?InventoryIntervalUnit $intervalUnit = null,
    ): ?Carbon {
        $date = Carbon::instance($from)->copy();

        return match ($frequency) {
            InventoryMaintenanceFrequency::Monthly => $date->addMonthsNoOverflow(1),
            InventoryMaintenanceFrequency::Quarterly => $date->addMonthsNoOverflow(3),
            InventoryMaintenanceFrequency::Semiannual => $date->addMonthsNoOverflow(6),
            InventoryMaintenanceFrequency::Annual => $date->addYearNoOverflow(),
            InventoryMaintenanceFrequency::OneTime => null,
            InventoryMaintenanceFrequency::Custom => $this->addCustom($date, $intervalValue, $intervalUnit),
        };
    }

    private function addCustom(Carbon $date, ?int $intervalValue, ?InventoryIntervalUnit $intervalUnit): Carbon
    {
        $value = max(1, (int) $intervalValue);

        return match ($intervalUnit) {
            InventoryIntervalUnit::Day => $date->addDays($value),
            InventoryIntervalUnit::Week => $date->addWeeks($value),
            InventoryIntervalUnit::Month => $date->addMonthsNoOverflow($value),
            InventoryIntervalUnit::Year => $date->addYearsNoOverflow($value),
            null => $date,
        };
    }
}
