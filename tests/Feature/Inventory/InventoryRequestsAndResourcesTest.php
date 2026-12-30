<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\ListInventoryLocations;
use App\Actions\Inventory\UpdateRestockRule;
use App\Data\Inventory\InventoryRestockRuleData;
use App\Enums\IncidentOperationalStatus;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\Inventory\InventoryRelationType;
use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskState;
use App\Http\Requests\Inventory\ReturnInventoryLoanRequest;
use App\Http\Requests\Inventory\StoreInventoryCategoryRequest;
use App\Http\Requests\Inventory\StoreInventoryItemRequest;
use App\Http\Requests\Inventory\StoreInventoryLocationRequest;
use App\Http\Requests\Inventory\UpdateInventoryItemRequest;
use App\Http\Resources\Inventory\InventoryCategoryResource;
use App\Http\Resources\Inventory\InventoryItemDetailResource;
use App\Http\Resources\Inventory\InventoryItemResource;
use App\Http\Resources\Inventory\InventoryLoanResource;
use App\Http\Resources\Inventory\InventoryLocationResource;
use App\Http\Resources\Inventory\InventoryWarrantyResource;
use App\Models\EconomicTransaction;
use App\Models\Incident;
use App\Models\InventoryItemPhoto;
use App\Models\InventoryItemRelation;
use App\Models\InventoryLoan;
use App\Models\InventoryWarranty;
use App\Models\Task;
use App\Models\TaskOccurrence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Inventory\Concerns\InteractsWithInventory;
use Tests\TestCase;

class InventoryRequestsAndResourcesTest extends TestCase
{
    use InteractsWithInventory, RefreshDatabase;

    public function test_category_location_and_item_resources_expose_expected_shapes(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        $room = $this->makeLocation($household, $user, $root, 'Salón', attributes: ['capacity_slots' => 4]);
        $category = $this->makeCategory($household, ['name' => 'Herramientas']);
        $item = $this->makeItem($household, $user, [
            'name' => 'Martillo',
            'category_id' => $category->id,
            'quantity' => 2,
            'location_id' => $room->id,
        ]);
        $transaction = EconomicTransaction::factory()->forHousehold($household)->createdBy($user)->shared()->create([
            'currency' => 'EUR',
            'amount_minor' => 10000,
        ]);
        $item->update([
            'purchase_price_minor' => 10000,
            'installation_cost_minor' => 2000,
            'currency' => 'EUR',
            'economic_transaction_id' => $transaction->id,
        ]);
        InventoryItemPhoto::factory()->create([
            'inventory_item_id' => $item->id,
            'is_primary' => true,
            'sort_order' => 0,
        ]);
        Incident::factory()->forHousehold($household)->create([
            'inventory_item_id' => $item->id,
            'severity' => IncidentSeverity::High,
            'operational_status' => IncidentOperationalStatus::OutOfService,
            'status' => IncidentStatus::Open,
            'cost_minor' => null,
        ]);
        Incident::factory()->forHousehold($household)->create([
            'inventory_item_id' => $item->id,
            'status' => IncidentStatus::Resolved,
            'resolved_at' => now(),
            'cost_minor' => 3000,
            'currency' => 'EUR',
        ]);
        InventoryLoan::factory()->create(['inventory_item_id' => $item->id, 'quantity' => 1, 'returned_quantity' => 0, 'returned_at' => null]);
        InventoryWarranty::factory()->create([
            'inventory_item_id' => $item->id,
            'is_active' => true,
            'expires_at' => now()->subDay()->toDateString(),
            'reminder_days_before' => 30,
        ]);
        InventoryWarranty::factory()->create([
            'inventory_item_id' => $item->id,
            'is_active' => true,
            'expires_at' => now()->addDays(5)->toDateString(),
            'reminder_days_before' => 30,
        ]);
        $linkedTask = Task::factory()->forHousehold($household)->create([
            'inventory_item_id' => $item->id,
            'kind' => TaskKind::Maintenance,
            'state' => TaskState::Pending,
            'due_date' => now()->addDays(2)->toDateString(),
        ]);
        TaskOccurrence::factory()->forTask($linkedTask)->create([
            'status' => TaskOccurrenceStatus::Completed,
            'completed_at' => now(),
            'real_cost_minor' => 1500,
            'currency' => 'EUR',
            'economic_transaction_id' => $transaction->id,
        ]);
        $related = $this->makeItem($household, $user, ['name' => 'Clavos']);
        InventoryItemRelation::factory()->create([
            'inventory_item_id' => $item->id,
            'related_item_id' => $related->id,
            'type' => InventoryRelationType::Consumable,
        ]);
        $this->makeItem($household, $user, ['name' => 'Restock', 'quantity' => 1]);
        app(UpdateRestockRule::class)->execute($item, InventoryRestockRuleData::fromArray([
            'min_quantity' => 5,
            'target_quantity' => 10,
            'alerts_enabled' => true,
            'auto_add_to_shopping_list' => true,
        ]), $user);

        $categoryData = (new InventoryCategoryResource($category))->resolve(Request::create('/'));
        $this->assertArrayHasKey('items_count', $categoryData);
        $this->assertArrayHasKey('translation_key', $categoryData);
        $this->assertArrayHasKey('suggested_blocks', $categoryData);
        $this->assertArrayNotHasKey('household_id', $categoryData);
        $this->assertSame($category->slug, $categoryData['slug']);

        $tree = app(ListInventoryLocations::class)->execute($household);
        $locationData = (new InventoryLocationResource($tree->first()))->resolve(Request::create('/'));
        $this->assertSame([$household->name], $locationData['breadcrumb_names']);
        $this->assertStringStartsWith('homeside://loc/', $locationData['qr_payload']);
        $this->assertArrayHasKey('occupancy', $locationData);
        $this->assertArrayHasKey('children', $locationData);
        $this->assertArrayHasKey('contents_summary', $locationData);
        $this->assertSame(1, count($locationData['children']));

        $loaded = $item->fresh()->load([
            'category', 'lots.location', 'units', 'photos', 'loans', 'taskIncidents',
            'warranties', 'tasks', 'restockRule', 'itemRelations.relatedItem',
            'documents', 'activityLogs.actor', 'ownerMember',
        ]);
        $summary = (new InventoryItemResource($loaded))->resolve(Request::create('/'));
        $this->assertSame('Martillo', $summary['name']);
        $this->assertTrue($summary['has_open_incident']);
        $this->assertTrue($summary['out_of_service']);
        $this->assertTrue($summary['borrowed']);
        $this->assertSame(1, $summary['active_loans_count']);
        $this->assertSame('expired', $summary['warranty_status']);
        $this->assertNotNull($summary['next_maintenance_at']);
        $this->assertTrue($summary['stock_low']);
        $this->assertNotNull($summary['thumbnail_url']);
        $this->assertSame($room->id, $summary['primary_location']['id']);
        $this->assertSame([$household->name, 'Salón'], $summary['location_breadcrumb']);

        $detailRequest = Request::create('/');
        $detailRequest->setUserResolver(fn () => $user);
        $detail = (new InventoryItemDetailResource($loaded))->resolve($detailRequest);
        $this->assertSame(1, count($detail['lots']));
        $this->assertSame(1, count($detail['relations']));
        $this->assertSame(2, count($detail['warranties']));
        $this->assertSame(1, count($detail['linked_tasks']));
        $this->assertSame(2, count($detail['linked_incidents']));
        $this->assertArrayHasKey('tasks_links', $detail);
        $this->assertArrayNotHasKey('maintenance_tasks', $detail);
        $this->assertArrayNotHasKey('maintenance_logs', $detail);
        $this->assertArrayNotHasKey('incidents', $detail);
        $this->assertSame(1, count($detail['loans']));
        $this->assertSame(1, count($detail['photos']));
        $this->assertNotNull($detail['restock_rule']);
        $this->assertSame(16500, $detail['cost_totals']['total_minor']);
        $this->assertSame($transaction->id, $detail['economic_links'][0]['transaction_id']);
        $this->assertTrue($detail['permissions']['can_edit']);

        $warrantyData = (new InventoryWarrantyResource(InventoryWarranty::query()->whereDate('expires_at', now()->addDays(5)->toDateString())->firstOrFail()))->resolve(Request::create('/'));
        $this->assertSame('expiring_soon', $warrantyData['status']);
        $this->assertTrue($warrantyData['is_expiring_soon']);

        $loanData = (new InventoryLoanResource(InventoryLoan::query()->where('inventory_item_id', $item->id)->firstOrFail()))->resolve(Request::create('/'));
        $this->assertSame('active', $loanData['status']);
        $this->assertSame(1.0, $loanData['remaining_quantity']);

    }

    public function test_form_requests_validate_precognitively_and_authorize_household_scope(): void
    {
        [$household, $user, , $root] = $this->makeInventoryHousehold();
        [$otherHousehold, $otherUser, , $otherRoot] = $this->makeInventoryHousehold();
        $foreignItem = $this->makeItem($otherHousehold, $otherUser);
        $foreignLoan = InventoryLoan::factory()->create(['inventory_item_id' => $foreignItem->id]);

        Route::middleware('web')->post('/__inventory_test/categories', fn (StoreInventoryCategoryRequest $request) => response()->json($request->validated()));
        Route::middleware('web')->post('/__inventory_test/locations/{household}', fn (StoreInventoryLocationRequest $request) => response()->json($request->validated()));
        Route::middleware('web')->post('/__inventory_test/items/{household}', fn (StoreInventoryItemRequest $request) => response()->json($request->validated()));
        Route::middleware('web')->put('/__inventory_test/items/{household}/{item}', fn (UpdateInventoryItemRequest $request) => response()->json($request->validated()));
        Route::middleware('web')->post('/__inventory_test/loans/{household}/{loan}/return', fn (ReturnInventoryLoanRequest $request) => response()->json($request->validated()));

        $this->actingAs($user)
            ->withPrecognition()
            ->withHeader('Accept', 'application/json')
            ->postJson('/__inventory_test/categories', ['name' => 'Practicables'])
            ->assertSuccessfulPrecognition();
        $this->assertDatabaseMissing('inventory_categories', ['name' => 'Practicables']);

        $this->actingAs($user)
            ->withPrecognition()
            ->withHeader('Accept', 'application/json')
            ->postJson('/__inventory_test/categories', ['name' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        $this->actingAs($user)
            ->withPrecognition()
            ->withHeader('Accept', 'application/json')
            ->postJson('/__inventory_test/locations/'.$household->id, ['parent_id' => $root->id, 'name' => 'Garaje', 'type' => 'home'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('type');
        $this->actingAs($user)
            ->withPrecognition()
            ->withHeader('Accept', 'application/json')
            ->postJson('/__inventory_test/locations/'.$household->id, ['parent_id' => $root->id, 'name' => 'Custom', 'type' => 'custom'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('custom_type');

        $this->actingAs($user)
            ->withPrecognition()
            ->withHeader('Accept', 'application/json')
            ->postJson('/__inventory_test/items/'.$household->id, ['name' => 'Objeto', 'category_id' => '00000000-0000-0000-0000-000000000000'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('category_id');

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->putJson('/__inventory_test/items/'.$household->id.'/'.$foreignItem->id, ['name' => 'Hack'])
            ->assertForbidden();

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->postJson('/__inventory_test/loans/'.$household->id.'/'.$foreignLoan->id.'/return', [])
            ->assertForbidden();
    }
}
