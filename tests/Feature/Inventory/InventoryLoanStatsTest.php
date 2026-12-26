<?php

namespace Tests\Feature\Inventory;

use App\Models\InventoryLoan;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

class InventoryLoanStatsTest extends InventoryWebTestCase
{
    public function test_loans_page_exposes_computed_stats(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 12:00:00'));

        try {
            [$household, $user] = $this->makeAdminHousehold();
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

            $this->actingAs($user)->get(route('households.inventory.loans.index', $household))
                ->assertOk()
                ->assertInertia(fn (Assert $page): Assert => $page
                    ->component('inventory/Loans')
                    ->where('stats.active_count', 2)
                    ->where('stats.overdue_count', 1)
                    ->where('stats.returns_this_week', 1)
                    ->where('stats.completed_count', 2)
                    ->has('active_loans', 2)
                    ->has('recent_returns', 2)
                );
        } finally {
            Carbon::setTestNow();
        }
    }
}
