<?php

namespace Tests\Feature\Inventory\Concerns;

use App\Actions\Inventory\CreateInventoryItem;
use App\Actions\Inventory\CreateInventoryLocation;
use App\Actions\Inventory\SeedHouseholdInventoryDefaults;
use App\Data\Inventory\InventoryItemData;
use App\Data\Inventory\InventoryLocationData;
use App\Enums\HouseholdRole;
use App\Enums\Inventory\InventoryLocationType;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\User;

trait InteractsWithInventory
{
    /**
     * @return array{0: Household, 1: User, 2: HouseholdMember, 3: InventoryLocation}
     */
    protected function makeInventoryHousehold(?User $user = null): array
    {
        $user ??= User::factory()->create();
        $household = Household::factory()->create(['created_by' => $user->id]);
        $member = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'user_id' => $user->id,
            'role' => HouseholdRole::Admin,
        ]);
        app(SeedHouseholdInventoryDefaults::class)->execute($household);
        $root = InventoryLocation::query()
            ->where('household_id', $household->id)
            ->whereNull('parent_id')
            ->firstOrFail();

        $user->refresh();

        return [$household, $user, $member, $root];
    }

    /** @param array<string, mixed> $attributes */
    protected function makeCategory(Household $household, array $attributes = []): InventoryCategory
    {
        return InventoryCategory::factory()->forHousehold($household)->create($attributes);
    }

    /** @param array<string, mixed> $attributes */
    protected function makeLocation(
        Household $household,
        User $actor,
        ?InventoryLocation $parent = null,
        string $name = 'Sala',
        InventoryLocationType $type = InventoryLocationType::Room,
        array $attributes = [],
    ): InventoryLocation {
        $parent ??= InventoryLocation::query()
            ->where('household_id', $household->id)
            ->whereNull('parent_id')
            ->firstOrFail();

        return app(CreateInventoryLocation::class)->execute(
            $household,
            InventoryLocationData::fromArray(array_merge([
                'parent_id' => $parent->id,
                'name' => $name,
                'type' => $type->value,
            ], $attributes)),
            $actor,
        );
    }

    /** @param array<string, mixed> $data */
    protected function makeItem(Household $household, User $actor, array $data = []): InventoryItem
    {
        return app(CreateInventoryItem::class)->execute(
            $household,
            InventoryItemData::fromArray(array_merge([
                'name' => 'Taladro',
                'quantity' => 2,
                'unit' => 'unit',
            ], $data)),
            $actor,
        );
    }
}
