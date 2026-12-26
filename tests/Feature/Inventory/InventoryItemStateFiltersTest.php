<?php

namespace Tests\Feature\Inventory;

use App\Enums\Inventory\InventoryIncidentImpact;
use App\Enums\Inventory\InventoryIncidentStatus;
use App\Enums\Inventory\InventoryItemLifecycleStatus;
use App\Models\Household;
use App\Models\InventoryIncident;
use App\Models\InventoryMaintenanceTask;
use App\Models\InventoryWarranty;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

class InventoryItemStateFiltersTest extends InventoryWebTestCase
{
    /**
     * @return array{household: Household, user: User, expected: array<string, list<string>>}
     */
    private function seedStateFixtures(): array
    {
        [$household, $user] = $this->makeAdminHousehold();

        $warrantyActive = $this->makeItem($household, $user, ['name' => 'Garantía indefinida']);
        InventoryWarranty::factory()->create([
            'inventory_item_id' => $warrantyActive->id,
            'is_active' => true,
            'expires_at' => null,
            'reminder_days_before' => 30,
        ]);

        $warrantySoon = $this->makeItem($household, $user, ['name' => 'Garantía próxima']);
        InventoryWarranty::factory()->create([
            'inventory_item_id' => $warrantySoon->id,
            'is_active' => true,
            'expires_at' => now()->addDays(5)->toDateString(),
            'reminder_days_before' => 10,
        ]);

        $warrantyExpired = $this->makeItem($household, $user, ['name' => 'Garantía caducada']);
        InventoryWarranty::factory()->create([
            'inventory_item_id' => $warrantyExpired->id,
            'is_active' => true,
            'expires_at' => now()->subDay()->toDateString(),
            'reminder_days_before' => 30,
        ]);

        $warrantyInactive = $this->makeItem($household, $user, ['name' => 'Garantía inactiva']);
        InventoryWarranty::factory()->create([
            'inventory_item_id' => $warrantyInactive->id,
            'is_active' => false,
            'expires_at' => now()->addDays(2)->toDateString(),
            'reminder_days_before' => 30,
        ]);

        $maintenanceDue = $this->makeItem($household, $user, ['name' => 'Mantenimiento próximo']);
        InventoryMaintenanceTask::factory()->create([
            'inventory_item_id' => $maintenanceDue->id,
            'is_active' => true,
            'next_due_at' => now()->addDays(2),
            'reminder_days_before' => 5,
        ]);

        $maintenanceOverdue = $this->makeItem($household, $user, ['name' => 'Mantenimiento vencido']);
        InventoryMaintenanceTask::factory()->create([
            'inventory_item_id' => $maintenanceOverdue->id,
            'is_active' => true,
            'next_due_at' => now()->subDays(2),
            'reminder_days_before' => 7,
        ]);

        $incident = $this->makeItem($household, $user, ['name' => 'Con incidencia']);
        InventoryIncident::factory()->create([
            'inventory_item_id' => $incident->id,
            'status' => InventoryIncidentStatus::Open,
            'impact' => InventoryIncidentImpact::Limited,
        ]);

        $archived = $this->makeItem($household, $user, ['name' => 'Archivado con todo']);
        InventoryWarranty::factory()->create([
            'inventory_item_id' => $archived->id,
            'is_active' => true,
            'expires_at' => now()->addDays(2)->toDateString(),
            'reminder_days_before' => 10,
        ]);
        InventoryMaintenanceTask::factory()->create([
            'inventory_item_id' => $archived->id,
            'is_active' => true,
            'next_due_at' => now()->addDay(),
            'reminder_days_before' => 5,
        ]);
        InventoryIncident::factory()->create([
            'inventory_item_id' => $archived->id,
            'status' => InventoryIncidentStatus::Open,
        ]);
        $archived->update([
            'lifecycle_status' => InventoryItemLifecycleStatus::Archived,
            'archived_at' => now(),
        ]);

        return [
            'household' => $household,
            'user' => $user,
            'expected' => [
                'warranty_active' => [$warrantyActive->id, $warrantySoon->id],
                'warranty_soon' => [$warrantySoon->id],
                'warranty_expired' => [$warrantyExpired->id],
                'maintenance_due' => [$maintenanceDue->id],
                'maintenance_overdue' => [$maintenanceOverdue->id],
                'incidents' => [$incident->id],
            ],
        ];
    }

    public function test_index_accepts_extended_state_filters_and_excludes_archived(): void
    {
        $fixtures = $this->seedStateFixtures();
        $household = $fixtures['household'];
        $user = $fixtures['user'];

        foreach ($fixtures['expected'] as $state => $expectedIds) {
            sort($expectedIds);

            $this->actingAs($user)->get(route('households.inventory.index', [
                'household' => $household,
                'state' => $state,
            ]))->assertOk()->assertInertia(fn (Assert $page): Assert => $page
                ->where('filters.state', $state)
                ->where('items.meta.total', count($expectedIds))
                ->where('items.data', function ($items) use ($expectedIds): bool {
                    $actual = collect($items)->pluck('id')->map(fn ($id): string => (string) $id)->all();
                    sort($actual);

                    return $actual === $expectedIds;
                })
            );
        }
    }

    public function test_index_normalizes_unknown_state_and_keeps_existing_tokens(): void
    {
        $fixtures = $this->seedStateFixtures();
        $household = $fixtures['household'];
        $user = $fixtures['user'];

        $this->actingAs($user)->get(route('households.inventory.index', [
            'household' => $household,
            'state' => 'unknown-token',
        ]))->assertOk()->assertInertia(fn (Assert $page): Assert => $page
            ->where('filters.state', 'active')
        );
    }
}
