<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\SeedGlobalInventoryCategories;
use App\Enums\HouseholdAccessProfile;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\InventoryLocation;
use App\Models\User;
use App\Support\HouseholdAccess;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inventory\Concerns\InteractsWithInventory;
use Tests\TestCase;

abstract class InventoryWebTestCase extends TestCase
{
    use InteractsWithInventory, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['inertia.testing.ensure_pages_exist' => false]);
        $this->seed(RolesAndPermissionsSeeder::class);
        app(SeedGlobalInventoryCategories::class)->execute();
    }

    /**
     * @return array{0: Household, 1: User, 2: HouseholdMember, 3: InventoryLocation}
     */
    protected function makeAdminHousehold(): array
    {
        [$household, $user, $member, $root] = $this->makeInventoryHousehold();
        $user->assignRole('user');
        $user->refresh();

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
        app(HouseholdAccess::class)->forget($user->id);
        $user->refresh();

        return $user;
    }
}
