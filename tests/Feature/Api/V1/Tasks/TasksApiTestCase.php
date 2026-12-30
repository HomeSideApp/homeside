<?php

namespace Tests\Feature\Api\V1\Tasks;

use App\Actions\Inventory\SeedGlobalInventoryCategories;
use App\Enums\HouseholdAccessProfile;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\User;
use App\Support\HouseholdAccess;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Tasks\Concerns\InteractsWithTasks;
use Tests\TestCase;

abstract class TasksApiTestCase extends TestCase
{
    use InteractsWithTasks, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        app(SeedGlobalInventoryCategories::class)->execute();
    }

    /** @return array{0: Household, 1: User, 2: HouseholdMember} */
    protected function makeAdminTasksHousehold(): array
    {
        [$household, $user, $member] = $this->makeTasksHousehold();
        $user->assignRole('user');
        $user->refresh();

        return [$household, $user, $member];
    }

    protected function addApiMember(Household $household, HouseholdAccessProfile $profile): User
    {
        [$user] = $this->addTasksMember($household, $profile);
        $user->assignRole('user');
        $user->refresh();
        app(HouseholdAccess::class)->forget($user->id);

        return $user;
    }
}
