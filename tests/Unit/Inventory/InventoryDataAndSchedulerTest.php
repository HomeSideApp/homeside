<?php

namespace Tests\Unit\Inventory;

use App\Data\Inventory\InventoryCategoryData;
use App\Data\Inventory\InventoryEconomyLinkData;
use App\Data\Inventory\InventoryItemData;
use App\Data\Inventory\MoveInventoryItemData;
use App\Enums\Inventory\InventoryCategoryKind;
use App\Enums\Inventory\InventoryIntervalUnit;
use App\Enums\Inventory\InventoryMaintenanceFrequency;
use App\Services\Inventory\InventoryMaintenanceScheduler;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class InventoryDataAndSchedulerTest extends TestCase
{
    public function test_category_data_defaults_kind_and_sort_order(): void
    {
        $data = InventoryCategoryData::fromArray(['name' => '  Tools  ']);

        $this->assertSame('Tools', $data->name);
        $this->assertSame(InventoryCategoryKind::Object, $data->kind);
        $this->assertSame(0, $data->sortOrder);
        $this->assertNull($data->icon);
    }

    public function test_item_data_normalizes_tags_specs_and_economy_links(): void
    {
        $data = InventoryItemData::fromArray([
            'name' => 'Drill',
            'tags' => ['garage', 'garage', ' tools '],
            'specs' => [
                ['label' => 'Voltage', 'value' => '18V'],
                'Weight' => '1.5kg',
            ],
            'economic_transaction_id' => 'tx-1',
            'installation_new_expense' => [
                'title' => 'Installation',
                'amount' => '12.50',
                'currency' => 'eur',
            ],
        ]);

        $this->assertSame(['garage', 'tools'], $data->tags);
        $this->assertSame([
            ['label' => 'Voltage', 'value' => '18V'],
            ['label' => 'Weight', 'value' => '1.5kg'],
        ], $data->specs);
        $this->assertSame('tx-1', $data->acquisitionLink?->economicTransactionId);
        $this->assertSame(1250, $data->installationLink?->newExpense?->amountMinor);
        $this->assertSame('EUR', $data->installationLink?->newExpense?->currency);
    }

    public function test_economy_link_data_is_null_for_empty_payload_and_parses_amount_minor(): void
    {
        $this->assertNull(InventoryEconomyLinkData::fromArray(null));
        $this->assertNull(InventoryEconomyLinkData::fromArray([]));

        $link = InventoryEconomyLinkData::fromArray([
            'new_expense' => ['title' => 'Expense', 'amount_minor' => 999, 'currency' => 'usd'],
        ]);

        $this->assertSame(999, $link?->newExpense?->amountMinor);
        $this->assertSame('USD', $link?->newExpense?->currency);
    }

    public function test_move_item_data_normalizes_unit_id_into_unit_ids(): void
    {
        $data = MoveInventoryItemData::fromArray([
            'location_id' => 'loc-1',
            'unit_id' => 'unit-1',
            'unit_ids' => ['unit-2', 'unit-1'],
        ]);

        $this->assertSame(['unit-2', 'unit-1'], $data->unitIds);
        $this->assertFalse($data->quantityProvided);
        $this->assertNull($data->quantity);
    }

    #[TestWith(['monthly', 1, 0])]
    #[TestWith(['quarterly', 3, 0])]
    #[TestWith(['semiannual', 6, 0])]
    #[TestWith(['annual', 12, 0])]
    public function test_scheduler_presets(string $frequency, int $months, int $days): void
    {
        $from = Carbon::parse('2026-01-15 10:00:00');
        $next = app(InventoryMaintenanceScheduler::class)->nextDue(
            $from,
            InventoryMaintenanceFrequency::from($frequency),
        );

        $this->assertNotNull($next);
        $this->assertSame($from->copy()->addMonthsNoOverflow($months)->addDays($days)->toDateTimeString(), $next->toDateTimeString());
    }

    public function test_scheduler_one_time_returns_null_and_custom_intervals_work(): void
    {
        $scheduler = app(InventoryMaintenanceScheduler::class);
        $from = Carbon::parse('2026-01-15 10:00:00');

        $this->assertNull($scheduler->nextDue($from, InventoryMaintenanceFrequency::OneTime));
        $this->assertSame(
            '2026-01-22 10:00:00',
            $scheduler->nextDue($from, InventoryMaintenanceFrequency::Custom, 7, InventoryIntervalUnit::Day)?->toDateTimeString(),
        );
        $this->assertSame(
            '2026-03-15 10:00:00',
            $scheduler->nextDue($from, InventoryMaintenanceFrequency::Custom, 2, InventoryIntervalUnit::Month)?->toDateTimeString(),
        );
    }
}
