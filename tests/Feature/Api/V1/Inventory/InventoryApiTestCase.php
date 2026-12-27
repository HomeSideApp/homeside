<?php

namespace Tests\Feature\Api\V1\Inventory;

use App\Actions\Inventory\SeedGlobalInventoryCategories;
use App\Enums\HouseholdAccessProfile;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\InventoryLocation;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inventory\Concerns\InteractsWithInventory;
use Tests\TestCase;

abstract class InventoryApiTestCase extends TestCase
{
    use InteractsWithInventory, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        app(SeedGlobalInventoryCategories::class)->execute();
    }

    /**
     * @return array{0: Household, 1: User, 2: HouseholdMember, 3: InventoryLocation}
     */
    protected function makeAdminInventoryHousehold(): array
    {
        [$household, $user, $member, $root] = $this->makeInventoryHousehold();
        $user->assignRole('user');

        return [$household, $user, $member, $root];
    }

    protected function addMember(Household $household, HouseholdAccessProfile $profile, ?User $user = null): User
    {
        $user ??= User::factory()->create();
        $user->assignRole('user');
        HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'user_id' => $user->id,
            'access_profile' => $profile,
        ]);
        $user->refresh();

        return $user;
    }
}
