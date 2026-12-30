<?php

namespace Tests\Feature\Inventory;

use App\Http\Resources\Inventory\InventoryItemDetailResource;
use App\Models\Incident;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Inventory\Concerns\InteractsWithInventory;
use Tests\TestCase;

class InventoryMaintenanceAndIncidentActionsTest extends TestCase
{
    use InteractsWithInventory, RefreshDatabase;

    public function test_legacy_inventory_maintenance_and_incident_tables_are_dropped(): void
    {
        $this->assertFalse(Schema::hasTable('inventory_maintenance_tasks'));
        $this->assertFalse(Schema::hasTable('inventory_maintenance_logs'));
        $this->assertFalse(Schema::hasTable('inventory_incidents'));
        $this->assertTrue(Schema::hasTable('tasks'));
        $this->assertTrue(Schema::hasTable('incidents'));
    }

    public function test_legacy_inventory_maintenance_and_incident_routes_are_retired(): void
    {
        foreach ([
            'households.inventory.items.maintenance-tasks.store',
            'households.inventory.items.maintenance-tasks.update',
            'households.inventory.items.maintenance-tasks.destroy',
            'households.inventory.items.maintenance-tasks.complete',
            'households.inventory.items.maintenance-logs.destroy',
            'households.inventory.items.incidents.store',
            'households.inventory.items.incidents.update',
            'households.inventory.items.incidents.resolve',
            'api.v1.households.inventory.items.maintenance-tasks.store',
            'api.v1.households.inventory.items.maintenance-tasks.update',
            'api.v1.households.inventory.items.maintenance-tasks.destroy',
            'api.v1.households.inventory.items.maintenance-tasks.complete',
            'api.v1.households.inventory.items.maintenance-logs.destroy',
            'api.v1.households.inventory.items.incidents.store',
            'api.v1.households.inventory.items.incidents.update',
            'api.v1.households.inventory.items.incidents.resolve',
        ] as $routeName) {
            $this->assertFalse(Route::has($routeName), 'Legacy route still registered: '.$routeName);
        }

        [$household, $user] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Caldera', 'quantity' => 1]);

        $this->actingAs($user)->post('/households/'.$household->id.'/inventory/items/'.$item->id.'/incidents', [
            'title' => 'No funciona',
            'impact' => 'limited',
        ])->assertNotFound();
    }

    public function test_inventory_item_detail_exposes_read_only_linked_tasks_and_incidents_summary(): void
    {
        [$household, $user] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Caldera', 'quantity' => 1]);
        $task = Task::factory()->forHousehold($household)->create([
            'inventory_item_id' => $item->id,
            'kind' => 'maintenance',
            'title' => 'Revisar caldera',
        ]);
        $incident = Incident::factory()->forHousehold($household)->create([
            'inventory_item_id' => $item->id,
            'title' => 'Presión irregular',
        ]);

        $loaded = $item->fresh()->load(['category', 'lots.location', 'units', 'photos', 'loans', 'taskIncidents', 'tasks', 'warranties', 'restockRule', 'itemRelations', 'documents', 'activityLogs', 'ownerMember']);
        $request = Request::create('/');
        $request->setUserResolver(fn () => $user);
        $data = (new InventoryItemDetailResource($loaded))->resolve($request);

        $this->assertSame($task->id, $data['linked_tasks'][0]['id']);
        $this->assertSame($incident->id, $data['linked_incidents'][0]['id']);
        $this->assertArrayHasKey('tasks_links', $data);
        $this->assertArrayNotHasKey('maintenance_tasks', $data);
        $this->assertArrayNotHasKey('maintenance_logs', $data);
        $this->assertArrayNotHasKey('incidents', $data);
    }
}
