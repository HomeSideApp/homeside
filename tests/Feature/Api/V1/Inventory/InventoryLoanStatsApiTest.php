<?php

namespace Tests\Feature\Api\V1\Inventory;

use App\Models\InventoryLoan;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

class InventoryLoanStatsApiTest extends InventoryApiTestCase
{
    public function test_api_loans_index_includes_stats_shape(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));

        try {
            [$household, $user] = $this->makeAdminInventoryHousehold();
            $item = $this->makeItem($household, $user, ['name' => 'Proyector', 'quantity' => 10]);

            InventoryLoan::factory()->create([
                'inventory_item_id' => $item->id,
                'quantity' => 1,
                'returned_quantity' => 0,
                'loaned_at' => now()->subDays(2),
                'expected_return_at' => now()->addDays(3),
                'returned_at' => null,
            ]);
            InventoryLoan::factory()->create([
                'inventory_item_id' => $item->id,
                'quantity' => 1,
                'returned_quantity' => 0,
                'loaned_at' => now()->subDays(10),
                'expected_return_at' => now()->subDay(),
                'returned_at' => null,
            ]);
            InventoryLoan::factory()->create([
                'inventory_item_id' => $item->id,
                'quantity' => 1,
                'returned_quantity' => 1,
                'loaned_at' => now()->subDays(4),
                'returned_at' => Carbon::parse('2026-12-29 10:00:00'),
            ]);
            InventoryLoan::factory()->create([
                'inventory_item_id' => $item->id,
                'quantity' => 1,
                'returned_quantity' => 1,
                'loaned_at' => now()->subDays(20),
                'returned_at' => Carbon::parse('2026-12-20 10:00:00'),
            ]);
            Sanctum::actingAs($user);

            $this->getJson(route('api.v1.households.inventory.loans.index', $household))
                ->assertOk()
                ->assertJsonStructure(['data', 'links', 'meta', 'stats' => ['active_count', 'overdue_count', 'returns_this_week', 'completed_count']])
                ->assertJsonPath('stats.active_count', 2)
                ->assertJsonPath('stats.overdue_count', 1)
                ->assertJsonPath('stats.returns_this_week', 1)
                ->assertJsonPath('stats.completed_count', 2)
                ->assertJsonPath('meta.total', 4);
        } finally {
            Carbon::setTestNow();
        }
    }
}
