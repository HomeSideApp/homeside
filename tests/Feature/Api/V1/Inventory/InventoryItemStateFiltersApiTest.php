<?php

namespace Tests\Feature\Api\V1\Inventory;

use App\Enums\Inventory\InventoryIncidentImpact;
use App\Enums\Inventory\InventoryIncidentStatus;
use App\Enums\Inventory\InventoryItemLifecycleStatus;
use App\Models\Household;
use App\Models\InventoryIncident;
use App\Models\InventoryMaintenanceTask;
use App\Models\InventoryWarranty;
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
