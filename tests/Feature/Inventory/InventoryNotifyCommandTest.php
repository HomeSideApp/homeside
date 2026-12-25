<?php

namespace Tests\Feature\Inventory;

use App\Models\InventoryAlertDispatch;
use App\Models\InventoryMaintenanceTask;
use App\Models\InventoryWarranty;
use App\Notifications\Inventory\InventoryAlertNotification;
use App\Support\HouseholdAccess;
use Illuminate\Support\Facades\Notification;

class InventoryNotifyCommandTest extends InventoryWebTestCase
{
    public function test_notify_due_command_dispatches_enabled_households_and_dedupes(): void
    {
        Notification::fake();
        [$household, $user] = $this->makeAdminHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Caldera', 'quantity' => 1]);
        InventoryWarranty::factory()->create([
            'inventory_item_id' => $item->id,
            'is_active' => true,
            'expires_at' => now()->addDays(3)->toDateString(),
            'reminder_days_before' => 30,
        ]);
        InventoryMaintenanceTask::factory()->create([
            'inventory_item_id' => $item->id,
            'is_active' => true,
            'next_due_at' => now()->subDay(),
            'reminder_days_before' => 7,
        ]);

        [$disabledHousehold, $disabledUser] = $this->makeAdminHousehold();
        $disabledItem = $this->makeItem($disabledHousehold, $disabledUser, ['name' => 'Apagado', 'quantity' => 1]);
        InventoryWarranty::factory()->create([
            'inventory_item_id' => $disabledItem->id,
            'is_active' => true,
            'expires_at' => now()->addDays(3)->toDateString(),
            'reminder_days_before' => 30,
        ]);
        $disabledHousehold->modules()->where('module', 'inventory')->update(['enabled' => false]);
        app(HouseholdAccess::class)->forget($disabledUser->id);

        $this->artisan('inventory:notify-due')
            ->expectsOutput('Dispatched 2 inventory alerts.')
            ->assertSuccessful();

        Notification::assertSentTimes(InventoryAlertNotification::class, 2);
        Notification::assertSentTo($user, InventoryAlertNotification::class);
        Notification::assertNotSentTo($disabledUser, InventoryAlertNotification::class);
        $this->assertSame(2, InventoryAlertDispatch::query()->where('household_id', $household->id)->count());
        $this->assertSame(0, InventoryAlertDispatch::query()->where('household_id', $disabledHousehold->id)->count());

        $this->artisan('inventory:notify-due')
            ->expectsOutput('Dispatched 0 inventory alerts.')
            ->assertSuccessful();
        Notification::assertSentTimes(InventoryAlertNotification::class, 2);
    }
}
