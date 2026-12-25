<?php

namespace Tests\Feature\Inventory;

use App\Data\Inventory\InventoryAlertData;
use App\Models\User;
use App\Notifications\Inventory\InventoryAlertNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

class InventorySharedNotificationsTest extends InventoryWebTestCase
{
    public function test_shared_prop_exposes_latest_notifications_and_mark_read_routes_work(): void
    {
        Mail::fake();
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Caldera', 'quantity' => 1]);
        $itemUrl = route('households.inventory.items.show', [$household, $item]);
        $data = new InventoryAlertData(
            type: 'warranty_upcoming',
            alertKey: 'warranty:test:upcoming',
            householdId: $household->id,
            householdName: $household->name,
            title: 'Garantía próxima a caducar',
            message: 'La garantía caduca pronto.',
            url: $itemUrl,
            replacements: ['warranty' => 'Garantía', 'item' => 'Caldera', 'date' => now()->addDays(5)->toDateString()],
            itemId: $item->id,
        );

        $user->notifyNow(new InventoryAlertNotification($data));
        $notification = $user->notifications()->firstOrFail();

        $this->actingAs($user)->get(route('households.inventory.index', $household))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('inventory/Index')
                ->where('notifications.unread_count', 1)
                ->has('notifications.items', 1)
                ->where('notifications.items.0.id', $notification->id)
                ->where('notifications.items.0.type', 'warranty_upcoming')
                ->where('notifications.items.0.title', 'Garantía próxima a caducar')
                ->where('notifications.items.0.message', 'La garantía caduca pronto.')
                ->where('notifications.items.0.url', $itemUrl)
                ->where('notifications.items.0.read_at', null)
            );

        $this->actingAs($user)->post(route('notifications.read', $notification))
            ->assertRedirect($itemUrl);
        $this->assertNotNull($notification->refresh()->read_at);
        $this->assertSame(0, $user->unreadNotifications()->count());

        $user->notifyNow(new InventoryAlertNotification($data));
        $user->notifyNow(new InventoryAlertNotification($data));
        $this->assertSame(2, $user->unreadNotifications()->count());

        $this->actingAs($user)->from($itemUrl)
            ->post(route('notifications.read-all'))
            ->assertRedirect($itemUrl);
        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->assertSame(0, $user->notifications()->whereNull('read_at')->count());

        $noUrl = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => InventoryAlertNotification::class,
            'data' => [
                'type' => 'low_stock',
                'title' => 'Stock bajo',
                'message' => 'Queda poco stock.',
            ],
        ]);
        $this->actingAs($user)->from($itemUrl)
            ->post(route('notifications.read', $noUrl))
            ->assertRedirect($itemUrl);
        $this->assertNotNull($noUrl->refresh()->read_at);

        $other = User::factory()->create();
        $other->assignRole('user');
        $other->notifyNow(new InventoryAlertNotification($data));
        $foreign = $other->notifications()->firstOrFail();
        $this->actingAs($user)->post(route('notifications.read', $foreign))->assertNotFound();
        $this->assertNull($foreign->refresh()->read_at);
    }
}
