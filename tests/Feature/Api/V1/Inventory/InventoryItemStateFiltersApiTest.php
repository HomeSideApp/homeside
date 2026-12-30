<?php

namespace Tests\Feature\Api\V1\Inventory;

use App\Enums\Inventory\InventoryItemLifecycleStatus;
use App\Models\Household;
use App\Models\Incident;
use App\Models\InventoryWarranty;
use App\Models\Task;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

class InventoryItemStateFiltersApiTest extends InventoryApiTestCase
{
    /**
     * @return array{household: Household, user: User, expected: array<string, list<string>>}
     */
    private function seedStateFixtures(): array
    {
        [$household, $user] = $this->makeAdminInventoryHousehold();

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

        $maintenanceDue = $this->makeItem($household, $user, ['name' => 'Mantenimiento próximo']);
        Task::factory()->forHousehold($household)->create([
            'inventory_item_id' => $maintenanceDue->id,
            'kind' => 'maintenance',
            'state' => 'pending',
            'due_date' => now()->addDays(2)->toDateString(),
        ]);

        $maintenanceOverdue = $this->makeItem($household, $user, ['name' => 'Mantenimiento vencido']);
        Task::factory()->forHousehold($household)->create([
            'inventory_item_id' => $maintenanceOverdue->id,
            'kind' => 'maintenance',
            'state' => 'pending',
            'due_date' => now()->subDays(2)->toDateString(),
        ]);

        $incident = $this->makeItem($household, $user, ['name' => 'Con incidencia']);
        Incident::factory()->forHousehold($household)->create([
            'inventory_item_id' => $incident->id,
            'status' => 'open',
            'operational_status' => 'partial',
        ]);

        $archived = $this->makeItem($household, $user, ['name' => 'Archivado con todo']);
        InventoryWarranty::factory()->create([
            'inventory_item_id' => $archived->id,
            'is_active' => true,
            'expires_at' => now()->addDays(2)->toDateString(),
            'reminder_days_before' => 10,
        ]);
        Task::factory()->forHousehold($household)->create([
            'inventory_item_id' => $archived->id,
            'kind' => 'maintenance',
            'state' => 'pending',
            'due_date' => now()->addDay()->toDateString(),
        ]);
        Incident::factory()->forHousehold($household)->create([
            'inventory_item_id' => $archived->id,
            'status' => 'open',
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

    public function test_api_index_accepts_extended_state_filters(): void
    {
        $fixtures = $this->seedStateFixtures();
        $household = $fixtures['household'];
        Sanctum::actingAs($fixtures['user']);

        foreach ($fixtures['expected'] as $state => $expectedIds) {
            sort($expectedIds);

            $response = $this->getJson(route('api.v1.households.inventory.items.index', [
                'household' => $household,
                'state' => $state,
            ]))->assertOk()
                ->assertJsonPath('meta.total', count($expectedIds));

            $actual = collect($response->json('data'))->pluck('id')->map(fn ($id): string => (string) $id)->all();
            sort($actual);
            $this->assertSame($expectedIds, $actual, 'Unexpected items for state '.$state);
        }

        $this->getJson(route('api.v1.households.inventory.items.index', [
            'household' => $household,
            'state' => 'unknown-token',
        ]))->assertStatus(422)->assertJsonValidationErrors('state');
    }
}
