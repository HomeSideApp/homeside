<?php

namespace Tests\Feature\Tasks\Concerns;

use App\Enums\HouseholdAccessProfile;
use App\Enums\HouseholdRole;
use App\Models\Contact;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\Task;
use App\Models\User;
use App\Support\HouseholdAccess;

trait InteractsWithTasks
{
    /**
     * @return array{0: Household, 1: User, 2: HouseholdMember}
     */
    protected function makeTasksHousehold(?User $user = null): array
    {
        $user ??= User::factory()->create();
        $household = Household::factory()->create(['created_by' => $user->id]);
        $member = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'user_id' => $user->id,
            'role' => HouseholdRole::Admin,
            'access_profile' => HouseholdAccessProfile::Admin,
        ]);

        $user->refresh();
        app(HouseholdAccess::class)->forget($user->id);

        return [$household, $user, $member];
    }

    /**
     * @return array{0: User, 1: HouseholdMember}
     */
    protected function addTasksMember(
        Household $household,
        HouseholdAccessProfile $profile = HouseholdAccessProfile::Member,
        array $moduleAccess = [],
    ): array {
        $user = User::factory()->create();
        $member = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'user_id' => $user->id,
            'role' => $profile->role(),
            'access_profile' => $profile,
            'module_access' => $moduleAccess === [] ? null : array_replace($profile->permissions(), $moduleAccess),
        ]);

        app(HouseholdAccess::class)->forget($user->id);

        return [$user, $member];
    }

    protected function makeInventoryLocation(Household $household, string $name = 'Lavadero'): InventoryLocation
    {
        return InventoryLocation::factory()->create([
            'household_id' => $household->id,
            'name' => $name,
        ]);
    }

    protected function makeInventoryItem(Household $household, array $attributes = []): InventoryItem
    {
        return InventoryItem::factory()->forHousehold($household)->create(array_merge([
            'name' => 'Caldera Vaillant',
            'quantity' => 5,
            'unit' => 'unit',
        ], $attributes));
    }

    protected function makeContact(Household $household, string $name = 'David Navarro'): Contact
    {
        return Contact::create([
            'household_id' => $household->id,
            'display_name' => $name,
            'type' => 'organization',
        ]);
    }

    protected function makeTransaction(Household $household, User $user, int $amount = 9200): EconomicTransaction
    {
        return EconomicTransaction::factory()
            ->forHousehold($household)
            ->createdBy($user)
            ->shared()
            ->create(['amount_minor' => $amount, 'currency' => 'EUR']);
    }

    protected function makeTask(Household $household, array $attributes = []): Task
    {
        return Task::factory()->forHousehold($household)->create($attributes);
    }
}
