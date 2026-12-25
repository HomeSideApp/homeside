<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\UpdateRestockRule;
use App\Data\Inventory\InventoryRestockRuleData;
use App\Enums\HouseholdAccessProfile;
use App\Enums\Inventory\InventoryMaintenanceFrequency;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\InventoryAlertDispatch;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\InventoryMaintenanceTask;
use App\Models\InventoryRestockRule;
use App\Models\InventoryWarranty;
use App\Models\User;
use App\Notifications\Inventory\InventoryAlertNotification;
use App\Services\Inventory\InventoryAlertDispatcher;
use App\Support\HouseholdAccess;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Notification;

class InventoryNotificationsTest extends InventoryWebTestCase
{
    public function test_dispatcher_sends_due_alerts_to_inventory_members_with_dedupe_and_payloads(): void
    {
        Notification::fake();
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $reader = $this->addMember($household, HouseholdAccessProfile::Reader);
        $excluded = User::factory()->create();
        $excluded->assignRole('user');
        HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'user_id' => $excluded->id,
            'access_profile' => HouseholdAccessProfile::Member,
            'module_access' => [
                'shopping_lists' => 'write',
                'recipes' => 'write',
                'economy' => 'write',
                'contacts' => 'write',
                'inventory' => 'none',
            ],
        ]);
        app(HouseholdAccess::class)->forget($excluded->id);

        $item = $this->makeItem($household, $user, ['name' => 'Caldera', 'quantity' => 1]);
        $expiring = InventoryWarranty::factory()->create([
            'inventory_item_id' => $item->id,
            'name' => 'Garantía caldera',
            'is_active' => true,
            'expires_at' => now()->addDays(5)->toDateString(),
            'reminder_days_before' => 30,
        ]);
        $expired = InventoryWarranty::factory()->create([
            'inventory_item_id' => $item->id,
            'name' => 'Garantía vieja',
            'is_active' => true,
            'expires_at' => now()->subDay()->toDateString(),
            'reminder_days_before' => 30,
        ]);
        $dueTask = InventoryMaintenanceTask::factory()->create([
            'inventory_item_id' => $item->id,
            'name' => 'Revisión anual',
            'frequency' => InventoryMaintenanceFrequency::Annual,
            'is_active' => true,
            'next_due_at' => now()->addDays(2),
            'reminder_days_before' => 7,
        ]);
        $overdueTask = InventoryMaintenanceTask::factory()->create([
            'inventory_item_id' => $item->id,
            'name' => 'Cambio de filtro',
            'frequency' => InventoryMaintenanceFrequency::Monthly,
            'is_active' => true,
            'next_due_at' => now()->subDays(2),
            'reminder_days_before' => 7,
        ]);
        $loan = InventoryLoan::factory()->create([
            'inventory_item_id' => $item->id,
            'quantity' => 1,
            'borrower_name' => 'Luis',
            'expected_return_at' => now()->subDays(3),
            'returned_quantity' => 0,
            'returned_at' => null,
        ]);
        $lowStockItem = $this->makeItem($household, $user, ['name' => 'Detergente', 'quantity' => 1]);
        app(UpdateRestockRule::class)->execute($lowStockItem, InventoryRestockRuleData::fromArray([
            'min_quantity' => 2,
            'target_quantity' => 5,
            'alerts_enabled' => true,
            'auto_add_to_shopping_list' => false,
        ]), $user);

        $dispatched = app(InventoryAlertDispatcher::class)->dispatchDueForHousehold($household);

        $this->assertSame(6, $dispatched);
        $this->assertSame(6, InventoryAlertDispatch::query()->where('household_id', $household->id)->count());
        $this->assertDatabaseHas('inventory_alert_dispatches', [
            'alert_key' => 'warranty:'.$expiring->id.':'.now()->addDays(5)->toDateString().':upcoming',
        ]);
        $this->assertDatabaseHas('inventory_alert_dispatches', [
            'alert_key' => 'warranty:'.$expired->id.':'.now()->subDay()->toDateString().':expired',
        ]);
        $this->assertDatabaseHas('inventory_alert_dispatches', [
            'alert_key' => 'maintenance:'.$dueTask->id.':'.now()->addDays(2)->toDateString().':due',
        ]);
        $this->assertDatabaseHas('inventory_alert_dispatches', [
            'alert_key' => 'maintenance:'.$overdueTask->id.':'.now()->subDays(2)->toDateString().':overdue',
        ]);
        $this->assertDatabaseHas('inventory_alert_dispatches', [
            'alert_key' => 'loan:'.$loan->id.':overdue:'.now()->subDays(3)->toDateString(),
        ]);
        $this->assertDatabaseHas('inventory_alert_dispatches', [
            'alert_key' => 'low_stock:'.$lowStockItem->id.':'.now()->toDateString(),
        ]);

        Notification::assertSentTimes(InventoryAlertNotification::class, 12);
        Notification::assertSentTo($user, InventoryAlertNotification::class, function (InventoryAlertNotification $notification, array $channels) use ($user, $household, $lowStockItem): bool {
            $payload = $notification->data->payload();
            $mail = $notification->toMail($user);

            return $channels === ['database', 'mail']
                && $notification->via($user) === ['database', 'mail']
                && $payload['type'] === 'low_stock'
                && $payload['item_id'] === $lowStockItem->id
                && $payload['household_id'] === $household->id
                && $payload['alert_key'] === 'low_stock:'.$lowStockItem->id.':'.now()->toDateString()
                && isset($payload['title'], $payload['message'], $payload['url'])
                && $mail instanceof MailMessage
                && is_string($mail->subject) && $mail->subject !== ''
                && is_string($mail->greeting) && $mail->greeting !== ''
                && $mail->actionUrl === route('households.inventory.items.show', [$household, $lowStockItem])
                && collect($mail->introLines)->contains(fn (string $line): bool => str_contains($line, $household->name));
        });

        Notification::assertSentTo($user, InventoryAlertNotification::class, function (InventoryAlertNotification $notification): bool {
            $payload = $notification->data->payload();

            return $payload['type'] === 'warranty_upcoming'
                && isset($payload['warranty_id'], $payload['item_id'], $payload['alert_key'])
                && str_contains($payload['url'], '/inventory/items/');
        });
        Notification::assertSentTo($reader, InventoryAlertNotification::class);
        Notification::assertNotSentTo($excluded, InventoryAlertNotification::class);

        $this->assertSame(0, app(InventoryAlertDispatcher::class)->dispatchDueForHousehold($household));
        Notification::assertSentTimes(InventoryAlertNotification::class, 12);
    }

    public function test_dispatcher_skips_alerts_without_recipients_and_respects_disabled_or_quiet_rules(): void
    {
        Notification::fake();
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Caldera', 'quantity' => 3]);
        $warranty = InventoryWarranty::factory()->create([
            'inventory_item_id' => $item->id,
            'is_active' => true,
            'expires_at' => now()->addDays(5)->toDateString(),
            'reminder_days_before' => 30,
        ]);
        InventoryWarranty::factory()->create([
            'inventory_item_id' => $item->id,
            'is_active' => true,
            'expires_at' => now()->addDays(200)->toDateString(),
            'reminder_days_before' => 30,
        ]);
        InventoryMaintenanceTask::factory()->create([
            'inventory_item_id' => $item->id,
            'is_active' => true,
            'next_due_at' => now()->addDays(30),
            'reminder_days_before' => 3,
        ]);
        InventoryLoan::factory()->create([
            'inventory_item_id' => $item->id,
            'quantity' => 1,
            'expected_return_at' => now()->addDays(5),
            'returned_quantity' => 0,
            'returned_at' => null,
        ]);
        InventoryRestockRule::factory()->create([
            'inventory_item_id' => $item->id,
            'min_quantity' => 5,
            'alerts_enabled' => false,
            'auto_add_to_shopping_list' => false,
        ]);
        $warningItem = $this->makeItem($household, $user, ['name' => 'Jabón', 'quantity' => 3]);
        InventoryRestockRule::factory()->create([
            'inventory_item_id' => $warningItem->id,
            'min_quantity' => 1,
            'warning_threshold' => 5,
            'alerts_enabled' => true,
            'auto_add_to_shopping_list' => false,
        ]);

        $dispatched = app(InventoryAlertDispatcher::class)->dispatchDueForHousehold($household);
        $this->assertSame(2, $dispatched);
        Notification::assertSentToTimes($user, InventoryAlertNotification::class, 2);
        $this->assertDatabaseHas('inventory_alert_dispatches', [
            'alert_key' => 'warranty:'.$warranty->id.':'.now()->addDays(5)->toDateString().':upcoming',
        ]);
        $this->assertDatabaseHas('inventory_alert_dispatches', [
            'alert_key' => 'low_stock:'.$warningItem->id.':'.now()->toDateString(),
        ]);

        $emptyHousehold = Household::factory()->create();
        $emptyMember = User::factory()->create();
        $emptyMember->assignRole('user');
        HouseholdMember::factory()->create([
            'household_id' => $emptyHousehold->id,
            'user_id' => $emptyMember->id,
            'access_profile' => HouseholdAccessProfile::Admin,
            'module_access' => [
                'shopping_lists' => 'write',
                'recipes' => 'write',
                'economy' => 'write',
                'contacts' => 'write',
                'inventory' => 'none',
            ],
        ]);
        app(HouseholdAccess::class)->forget($emptyMember->id);
        $emptyItem = InventoryItem::factory()->forHousehold($emptyHousehold)->create([
            'name' => 'Sin acceso',
            'quantity' => 1,
        ]);
        InventoryWarranty::factory()->create([
            'inventory_item_id' => $emptyItem->id,
            'is_active' => true,
            'expires_at' => now()->addDays(2)->toDateString(),
            'reminder_days_before' => 30,
        ]);

        $this->assertSame(0, app(InventoryAlertDispatcher::class)->dispatchDueForHousehold($emptyHousehold));
        $this->assertSame(0, InventoryAlertDispatch::query()->where('household_id', $emptyHousehold->id)->count());
    }

    public function test_immediate_low_stock_event_dispatches_notification_once_per_day(): void
    {
        Notification::fake();
        [$household, $user] = $this->makeAdminHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Papel higiénico', 'quantity' => 5, 'unit' => 'pack']);
        app(UpdateRestockRule::class)->execute($item, InventoryRestockRuleData::fromArray([
            'min_quantity' => 2,
            'target_quantity' => 4,
            'alerts_enabled' => true,
            'auto_add_to_shopping_list' => false,
        ]), $user);

        $this->actingAs($user)->post(route('households.inventory.items.stock', [$household, $item]), [
            'mode' => 'delta',
            'quantity' => -3,
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]));

        $key = 'low_stock:'.$item->id.':'.now()->toDateString();
        $this->assertDatabaseHas('inventory_alert_dispatches', ['alert_key' => $key, 'household_id' => $household->id]);
        Notification::assertSentTo($user, InventoryAlertNotification::class, function (InventoryAlertNotification $notification) use ($item, $household, $key): bool {
            $payload = $notification->data->payload();

            return $payload['type'] === 'low_stock'
                && $payload['alert_key'] === $key
                && $payload['item_id'] === $item->id
                && $payload['household_id'] === $household->id;
        });

        $this->actingAs($user)->post(route('households.inventory.items.stock', [$household, $item]), [
            'mode' => 'delta',
            'quantity' => -1,
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]));

        Notification::assertSentToTimes($user, InventoryAlertNotification::class, 1);
        $this->assertSame(1, InventoryAlertDispatch::query()->where('alert_key', $key)->count());
    }
}
