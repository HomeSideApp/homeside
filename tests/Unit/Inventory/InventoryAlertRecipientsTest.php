<?php

namespace Tests\Unit\Inventory;

use App\Enums\HouseholdAccessProfile;
use App\Models\HouseholdMember;
use App\Models\User;
use App\Services\Inventory\InventoryAlertRecipients;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inventory\Concerns\InteractsWithInventory;
use Tests\TestCase;

class InventoryAlertRecipientsTest extends TestCase
{
    use InteractsWithInventory, RefreshDatabase;

    public function test_recipients_include_members_with_inventory_access_and_prioritize_responsible_member(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        [$household, $admin] = $this->makeInventoryHousehold();
        $responsibleUser = User::factory()->create();
        $responsible = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'user_id' => $responsibleUser->id,
            'access_profile' => HouseholdAccessProfile::Member,
        ]);
        $excludedUser = User::factory()->create();
        HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'user_id' => $excludedUser->id,
            'access_profile' => HouseholdAccessProfile::Member,
            'module_access' => [
                'shopping_lists' => 'write',
                'recipes' => 'write',
                'economy' => 'write',
                'contacts' => 'write',
                'inventory' => 'none',
            ],
        ]);

        $recipients = app(InventoryAlertRecipients::class)->forHousehold($household, $responsible->id);
        $ids = $recipients->pluck('id')->all();

        $this->assertSame($responsibleUser->id, $ids[0]);
        $this->assertContains($admin->id, $ids);
        $this->assertNotContains($excludedUser->id, $ids);
        $this->assertCount(2, $ids);
    }
}
