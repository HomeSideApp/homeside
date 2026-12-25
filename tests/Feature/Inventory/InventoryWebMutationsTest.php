<?php

namespace Tests\Feature\Inventory;

use App\Enums\Inventory\InventoryLocationType;
use App\Models\InventoryIncident;
use App\Models\InventoryItem;
use App\Models\InventoryItemLocation;
use App\Models\InventoryItemRelation;
use App\Models\InventoryLoan;
use App\Models\InventoryMaintenanceLog;
use App\Models\InventoryMaintenanceTask;
use App\Models\InventoryRestockRule;
use App\Models\InventoryWarranty;

class InventoryWebMutationsTest extends InventoryWebTestCase
{
    public function test_location_lifecycle_bulk_assign_and_redirects(): void
    {
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Sala');
        $item = $this->makeItem($household, $user, ['name' => 'Tornillos', 'quantity' => 4]);

        $this->actingAs($user)->get(route('households.inventory.locations.index', $household))
            ->assertRedirect(route('households.inventory.storage.index', $household));
        $this->actingAs($user)->get(route('households.inventory.locations.create', $household))
            ->assertRedirect(route('households.inventory.storage.index', $household));
        $this->actingAs($user)->get(route('households.inventory.locations.edit', [$household, $room]))
            ->assertRedirect(route('households.inventory.locations.show', [$household, $room]));

        $created = $this->actingAs($user)->post(route('households.inventory.locations.store', $household), [
            'parent_id' => $root->id,
            'name' => 'Garaje',
            'type' => 'garage',
        ]);
        $location = $household->inventoryLocations()->where('name', 'Garaje')->firstOrFail();
        $created->assertRedirect(route('households.inventory.locations.show', [$household, $location]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.location_created')]);

        $this->actingAs($user)->put(route('households.inventory.locations.update', [$household, $location]), [
            'name' => 'Garaje nuevo',
            'type' => 'storage',
            'capacity_slots' => 12,
        ])->assertRedirect(route('households.inventory.locations.show', [$household, $location]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.location_updated')]);
        $this->assertSame('Garaje nuevo', $location->refresh()->name);
        $this->assertSame(12, $location->capacity_slots);

        $this->actingAs($user)->post(route('households.inventory.locations.move', [$household, $location]), [
            'parent_id' => $room->id,
        ])->assertRedirect(route('households.inventory.locations.show', [$household, $location]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.location_moved')]);
        $this->assertSame($room->id, $location->refresh()->parent_id);

        $this->actingAs($user)->from(route('households.inventory.index', $household))
            ->post(route('households.inventory.move', $household), [
                'location_id' => $room->id,
                'items' => [['item_id' => $item->id, 'quantity' => 2]],
            ])
            ->assertRedirect(route('households.inventory.index', $household))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.items_assigned')]);
        $this->assertSame(2.0, (float) InventoryItemLocation::query()
            ->where('inventory_item_id', $item->id)
            ->where('location_id', $room->id)
            ->value('quantity'));

        $empty = $this->makeLocation($household, $user, $root, 'Vacía', InventoryLocationType::Box);
        $this->actingAs($user)->delete(route('households.inventory.locations.destroy', [$household, $empty]))
            ->assertRedirect(route('households.inventory.storage.index', $household))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.location_deleted')]);
        $this->assertDatabaseMissing('inventory_locations', ['id' => $empty->id]);
    }

    public function test_item_lifecycle_mutations(): void
    {
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Sala');
        $room2 = $this->makeLocation($household, $user, $root, 'Trastero');
        $category = $this->makeCategory($household, ['name' => 'Herramientas']);

        $created = $this->actingAs($user)->post(route('households.inventory.items.store', $household), [
            'name' => 'Taladro',
            'category_id' => $category->id,
            'quantity' => 2,
            'unit' => 'unit',
            'location_id' => $room->id,
        ]);
        $item = InventoryItem::query()->where('household_id', $household->id)->firstOrFail();
        $created->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.item_created')]);
        $this->assertSame('HS-INV-0001', $item->code);

        $this->actingAs($user)->put(route('households.inventory.items.update', [$household, $item]), [
            'name' => 'Taladro percutor',
            'category_id' => $category->id,
            'quantity' => 3,
            'unit' => 'unit',
            'condition' => 'good',
            'location_id' => $room->id,
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.item_updated')]);
        $this->assertSame('Taladro percutor', $item->refresh()->name);
        $this->assertSame(3.0, (float) $item->quantity);

        $this->actingAs($user)->post(route('households.inventory.items.move', [$household, $item]), [
            'location_id' => $room2->id,
            'quantity' => 1,
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.item_moved')]);
        $this->assertSame(1.0, (float) InventoryItemLocation::query()
            ->where('inventory_item_id', $item->id)
            ->where('location_id', $room2->id)
            ->value('quantity'));

        $this->actingAs($user)->post(route('households.inventory.items.individualize', [$household, $item]), [
            'count' => 1,
            'serial_prefix' => 'SN',
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.units_individualized')]);
        $this->assertDatabaseHas('inventory_item_units', [
            'inventory_item_id' => $item->id,
            'serial_number' => 'SN-01',
        ]);

        $this->actingAs($user)->post(route('households.inventory.items.archive', [$household, $item]), [
            'reason' => 'end_of_life',
            'notes' => 'Ya no sirve',
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.item_archived')]);
        $this->assertSame('archived', $item->refresh()->lifecycle_status->value);

        $this->actingAs($user)->get(route('households.inventory.items.index', $household))
            ->assertRedirect(route('households.inventory.index', $household));
    }

    public function test_item_subresource_mutations(): void
    {
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Lavadora', 'quantity' => 1]);
        $related = $this->makeItem($household, $user, ['name' => 'Detergente', 'quantity' => 1]);

        $warrantyResponse = $this->actingAs($user)->post(route('households.inventory.items.warranties.store', [$household, $item]), [
            'name' => 'Garantía extendida',
            'provider' => 'Tienda',
            'starts_at' => now()->toDateString(),
            'expires_at' => now()->addYear()->toDateString(),
            'reminder_days_before' => 30,
        ]);
        $warranty = InventoryWarranty::query()->where('inventory_item_id', $item->id)->firstOrFail();
        $warrantyResponse->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.warranty_created')]);

        $this->actingAs($user)->put(route('households.inventory.items.warranties.update', [$household, $item, $warranty]), [
            'name' => 'Garantía actualizada',
            'starts_at' => now()->toDateString(),
            'expires_at' => now()->addYears(2)->toDateString(),
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]));
        $this->assertSame('Garantía actualizada', $warranty->refresh()->name);

        $this->actingAs($user)->delete(route('households.inventory.items.warranties.destroy', [$household, $item, $warranty]))
            ->assertRedirect(route('households.inventory.items.show', [$household, $item]));
        $this->assertDatabaseMissing('inventory_warranties', ['id' => $warranty->id]);

        $this->actingAs($user)->post(route('households.inventory.items.maintenance-tasks.store', [$household, $item]), [
            'name' => 'Limpieza de filtros',
            'frequency' => 'monthly',
            'reminder_days_before' => 5,
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.maintenance_task_created')]);
        $task = InventoryMaintenanceTask::query()->where('inventory_item_id', $item->id)->firstOrFail();

        $this->actingAs($user)->put(route('households.inventory.items.maintenance-tasks.update', [$household, $item, $task]), [
            'name' => 'Limpieza profunda',
            'frequency' => 'monthly',
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]));
        $this->assertSame('Limpieza profunda', $task->refresh()->name);

        $this->actingAs($user)->post(route('households.inventory.items.maintenance-tasks.complete', [$household, $item, $task]), [
            'cost_minor' => 1500,
            'currency' => 'EUR',
            'notes' => 'Hecho',
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.maintenance_completed')]);
        $log = InventoryMaintenanceLog::query()->where('inventory_item_id', $item->id)->firstOrFail();

        $this->actingAs($user)->delete(route('households.inventory.items.maintenance-logs.destroy', [$household, $item, $log]))
            ->assertRedirect(route('households.inventory.items.show', [$household, $item]));
        $this->assertDatabaseMissing('inventory_maintenance_logs', ['id' => $log->id]);

        $this->actingAs($user)->delete(route('households.inventory.items.maintenance-tasks.destroy', [$household, $item, $task]))
            ->assertRedirect(route('households.inventory.items.show', [$household, $item]));
        $this->assertDatabaseMissing('inventory_maintenance_tasks', ['id' => $task->id]);

        $this->actingAs($user)->post(route('households.inventory.items.incidents.store', [$household, $item]), [
            'title' => 'No centrifuga',
            'impact' => 'limited',
            'description' => 'Ruido fuerte',
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.incident_created')]);
        $incident = InventoryIncident::query()->where('inventory_item_id', $item->id)->firstOrFail();

        $this->actingAs($user)->put(route('households.inventory.items.incidents.update', [$household, $item, $incident]), [
            'title' => 'No centrifuga ni drena',
            'impact' => 'limited',
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]));
        $this->assertSame('No centrifuga ni drena', $incident->refresh()->title);

        $this->actingAs($user)->post(route('households.inventory.items.incidents.resolve', [$household, $item, $incident]), [
            'resolution_notes' => 'Cambio de correa',
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.incident_resolved')]);
        $this->assertSame('resolved', $incident->refresh()->status->value);

        $this->actingAs($user)->put(route('households.inventory.items.restock-rule.update', [$household, $item]), [
            'min_quantity' => 2,
            'target_quantity' => 5,
            'alerts_enabled' => true,
            'auto_add_to_shopping_list' => true,
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.restock_rule_updated')]);
        $rule = InventoryRestockRule::query()->where('inventory_item_id', $item->id)->firstOrFail();
        $this->assertSame(2.0, (float) $rule->min_quantity);

        $this->actingAs($user)->post(route('households.inventory.items.restock-rule.update', [$household, $item]), [
            'min_quantity' => 3,
            'alerts_enabled' => false,
            'auto_add_to_shopping_list' => false,
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]));
        $this->assertSame(3.0, (float) $rule->refresh()->min_quantity);

        $this->actingAs($user)->delete(route('households.inventory.items.restock-rule.destroy', [$household, $item]))
            ->assertRedirect(route('households.inventory.items.show', [$household, $item]));
        $this->assertDatabaseMissing('inventory_restock_rules', ['id' => $rule->id]);

        $this->actingAs($user)->post(route('households.inventory.items.relations.store', [$household, $item]), [
            'related_item_id' => $related->id,
            'type' => 'consumable',
            'quantity' => 1,
        ])->assertRedirect(route('households.inventory.items.show', [$household, $item]))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.relation_created')]);
        $relation = InventoryItemRelation::query()->where('inventory_item_id', $item->id)->firstOrFail();

        $this->actingAs($user)->delete(route('households.inventory.items.relations.destroy', [$household, $item, $relation]))
            ->assertRedirect(route('households.inventory.items.show', [$household, $item]));
        $this->assertDatabaseMissing('inventory_item_relations', ['id' => $relation->id]);
    }

    public function test_categories_and_loans_web_flows(): void
    {
        [$household, $user, , $root] = $this->makeAdminHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Proyector', 'quantity' => 4]);

        $this->actingAs($user)->post(route('households.inventory.categories.store', $household), [
            'name' => 'Jardinería',
            'icon' => 'Sprout',
            'color' => '#22C55E',
            'kind' => 'object',
            'sort_order' => 3,
        ])->assertRedirect(route('households.inventory.categories.index', $household))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.category_created')]);
        $category = $household->inventoryCategories()->where('name', 'Jardinería')->firstOrFail();

        $this->actingAs($user)->put(route('households.inventory.categories.update', [$household, $category]), [
            'name' => 'Jardín',
            'icon' => 'TreeDeciduous',
            'color' => '#16A34A',
            'kind' => 'object',
        ])->assertRedirect(route('households.inventory.categories.index', $household))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.category_updated')]);
        $this->assertSame('Jardín', $category->refresh()->name);

        $this->actingAs($user)->delete(route('households.inventory.categories.destroy', [$household, $category]))
            ->assertRedirect(route('households.inventory.categories.index', $household))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.category_deleted')]);
        $this->assertDatabaseMissing('inventory_categories', ['id' => $category->id]);

        $this->actingAs($user)->post(route('households.inventory.loans.store', $household), [
            'inventory_item_id' => $item->id,
            'quantity' => 2,
            'borrower_name' => 'Luis',
            'expected_return_at' => now()->addWeek()->toDateString(),
        ])->assertRedirect(route('households.inventory.loans.index', $household))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.loan_created')]);
        $loan = InventoryLoan::query()->where('inventory_item_id', $item->id)->firstOrFail();

        $this->actingAs($user)->post(route('households.inventory.loans.return', [$household, $loan]), [
            'return_quantity' => 1,
        ])->assertRedirect(route('households.inventory.loans.index', $household))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => __('inventory.toasts.loan_returned')]);
        $this->assertSame(1.0, (float) $loan->refresh()->returned_quantity);
        $this->assertNull($loan->returned_at);

        $this->actingAs($user)->post(route('households.inventory.loans.return', [$household, $loan]), [])
            ->assertRedirect(route('households.inventory.loans.index', $household));
        $this->assertNotNull($loan->refresh()->returned_at);
    }
}
