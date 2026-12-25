<?php

namespace Tests\Feature\Inventory;

use App\Enums\Inventory\InventoryAcquisitionMethod;
use App\Enums\Inventory\InventoryArchiveReason;
use App\Enums\Inventory\InventoryCategoryKind;
use App\Enums\Inventory\InventoryConditionAtAcquisition;
use App\Enums\Inventory\InventoryDocumentKind;
use App\Enums\Inventory\InventoryIncidentImpact;
use App\Enums\Inventory\InventoryIncidentStatus;
use App\Enums\Inventory\InventoryIntervalUnit;
use App\Enums\Inventory\InventoryItemCondition;
use App\Enums\Inventory\InventoryItemLifecycleStatus;
use App\Enums\Inventory\InventoryLocationType;
use App\Enums\Inventory\InventoryMaintenanceFrequency;
use App\Enums\Inventory\InventoryOwnerType;
use App\Enums\Inventory\InventoryRelationType;
use App\Enums\Inventory\InventoryUnit;
use App\Models\Contact;
use App\Models\EconomicDocument;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\InventoryActivityLog;
use App\Models\InventoryAlertDispatch;
use App\Models\InventoryCategory;
use App\Models\InventoryDocument;
use App\Models\InventoryIncident;
use App\Models\InventoryItem;
use App\Models\InventoryItemLocation;
use App\Models\InventoryItemPhoto;
use App\Models\InventoryItemRelation;
use App\Models\InventoryItemUnit;
use App\Models\InventoryLoan;
use App\Models\InventoryLocation;
use App\Models\InventoryMaintenanceLog;
use App\Models\InventoryMaintenanceTask;
use App\Models\InventoryRestockRule;
use App\Models\InventoryWarranty;
use App\Models\ListItem;
use App\Models\ShoppingList;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_item_casts_relations_and_scopes(): void
    {
        $household = Household::factory()->create();
        $category = InventoryCategory::factory()->forHousehold($household)->create([
            'kind' => InventoryCategoryKind::Asset,
        ]);
        $item = InventoryItem::factory()->forHousehold($household)->create([
            'category_id' => $category->id,
            'condition' => InventoryItemCondition::Good,
            'unit' => InventoryUnit::Box,
            'quantity' => 2.5,
            'tags' => ['garage', 'tools'],
            'specs' => ['voltage' => '230V'],
            'acquisition_method' => InventoryAcquisitionMethod::Purchase,
            'condition_at_acquisition' => InventoryConditionAtAcquisition::New,
            'owner_type' => InventoryOwnerType::Household,
        ])->refresh();

        $this->assertSame($household->id, $item->household->id);
        $this->assertSame($category->id, $item->category->id);
        $this->assertSame(InventoryCategoryKind::Asset, $item->category->kind);
        $this->assertSame(InventoryItemCondition::Good, $item->condition);
        $this->assertSame(InventoryUnit::Box, $item->unit);
        $this->assertSame(InventoryItemLifecycleStatus::Active, $item->lifecycle_status);
        $this->assertSame(InventoryAcquisitionMethod::Purchase, $item->acquisition_method);
        $this->assertSame(InventoryConditionAtAcquisition::New, $item->condition_at_acquisition);
        $this->assertSame(InventoryOwnerType::Household, $item->owner_type);
        $this->assertSame(['garage', 'tools'], $item->tags);
        $this->assertSame(['voltage' => '230V'], $item->specs);
        $this->assertSame(2.5, $item->quantity);

        $archived = InventoryItem::factory()->forHousehold($household)->archived()->create([
            'archive_reason' => InventoryArchiveReason::EndOfLife,
        ])->refresh();
        $this->assertSame(InventoryItemLifecycleStatus::Archived, $archived->lifecycle_status);
        $this->assertSame(InventoryArchiveReason::EndOfLife, $archived->archive_reason);

        $this->assertSame([$item->id], InventoryItem::query()->forHousehold($household->id)->active()->pluck('id')->all());
        $this->assertSame([$archived->id], InventoryItem::query()->forHousehold($household->id)->archived()->pluck('id')->all());
        $this->assertSame(2, $household->inventoryItems()->count());
    }

    public function test_lots_units_and_total_stock_helpers(): void
    {
        $household = Household::factory()->create();
        $item = InventoryItem::factory()->forHousehold($household)->create(['quantity' => 2.5]);
        $location = InventoryLocation::factory()->create([
            'household_id' => $household->id,
            'type' => InventoryLocationType::Room,
        ]);

        $lot = InventoryItemLocation::factory()->create([
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'quantity' => 1.5,
        ]);
        $unit = InventoryItemUnit::factory()->create([
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'condition' => InventoryItemCondition::NeedsRepair,
        ])->refresh();

        $this->assertSame(1.5, $lot->quantity);
        $this->assertSame($item->id, $lot->item->id);
        $this->assertSame($location->id, $lot->location->id);
        $this->assertSame(InventoryItemCondition::NeedsRepair, $unit->condition);
        $this->assertSame($item->id, $unit->item->id);
        $this->assertSame($location->id, $unit->location->id);
        $this->assertTrue($location->items()->whereKey($item->id)->exists());
        $this->assertSame(1, $item->locations()->count());
        $this->assertSame(1, $item->units()->count());
        $this->assertSame(3.5, $item->fresh()->totalStock());
    }

    public function test_effective_condition_respects_open_out_of_service_incidents(): void
    {
        $household = Household::factory()->create();
        $item = InventoryItem::factory()->forHousehold($household)->create([
            'condition' => InventoryItemCondition::Good,
        ]);

        $preventive = InventoryIncident::factory()->create([
            'inventory_item_id' => $item->id,
            'impact' => InventoryIncidentImpact::Preventive,
            'status' => InventoryIncidentStatus::Open,
            'occurred_at' => now(),
        ]);
        $this->assertSame(InventoryItemCondition::Good, $item->fresh()->effectiveCondition());
        $this->assertCount(1, InventoryIncident::query()->open()->get());

        $blocking = InventoryIncident::factory()->create([
            'inventory_item_id' => $item->id,
            'impact' => InventoryIncidentImpact::OutOfService,
            'status' => InventoryIncidentStatus::Open,
            'occurred_at' => now(),
        ]);
        $this->assertSame(InventoryItemCondition::OutOfService, $item->fresh()->effectiveCondition());
        $this->assertCount(1, InventoryIncident::query()->outOfService()->open()->get());

        $blocking->update([
            'status' => InventoryIncidentStatus::Resolved,
            'resolved_at' => now(),
            'resolution_notes' => 'Repaired',
        ]);

        $this->assertSame(InventoryItemCondition::Good, $item->fresh()->effectiveCondition());
        $this->assertSame(InventoryIncidentStatus::Resolved, $blocking->refresh()->status);
        $this->assertInstanceOf(CarbonInterface::class, $blocking->resolved_at);
        $this->assertSame(InventoryIncidentImpact::OutOfService, $blocking->impact);
        $this->assertCount(1, InventoryIncident::query()->resolved()->get());
        $this->assertSame($item->id, $preventive->item->id);
    }

    public function test_warranty_and_maintenance_scopes_and_casts(): void
    {
        $household = Household::factory()->create();
        $item = InventoryItem::factory()->forHousehold($household)->create();

        $soon = InventoryWarranty::factory()->create([
            'inventory_item_id' => $item->id,
            'starts_at' => now()->subMonth(),
            'expires_at' => now()->addDays(5),
            'is_active' => true,
            'reminder_days_before' => 30,
        ])->refresh();
        InventoryWarranty::factory()->create([
            'inventory_item_id' => $item->id,
            'expires_at' => now()->subDay(),
            'is_active' => true,
        ]);
        InventoryWarranty::factory()->create([
            'inventory_item_id' => $item->id,
            'expires_at' => now()->addDays(60),
            'is_active' => true,
        ]);

        $this->assertTrue($soon->is_active);
        $this->assertSame(30, $soon->reminder_days_before);
        $this->assertCount(1, InventoryWarranty::query()->expiringWithin(10)->get());
        $this->assertCount(1, InventoryWarranty::query()->expired()->get());
        $this->assertSame($item->id, $soon->item->id);

        $task = InventoryMaintenanceTask::factory()->create([
            'inventory_item_id' => $item->id,
            'frequency' => InventoryMaintenanceFrequency::Custom,
            'interval_value' => 3,
            'interval_unit' => InventoryIntervalUnit::Week,
            'next_due_at' => now()->addDays(2),
            'is_active' => true,
        ])->refresh();
        InventoryMaintenanceTask::factory()->create([
            'inventory_item_id' => $item->id,
            'next_due_at' => now()->subDay(),
            'is_active' => true,
        ]);
        InventoryMaintenanceTask::factory()->create([
            'inventory_item_id' => $item->id,
            'next_due_at' => now()->addDays(60),
            'is_active' => true,
        ]);

        $this->assertSame(InventoryMaintenanceFrequency::Custom, $task->frequency);
        $this->assertSame(InventoryIntervalUnit::Week, $task->interval_unit);
        $this->assertSame(3, $task->interval_value);
        $this->assertTrue($task->is_active);
        $this->assertCount(1, InventoryMaintenanceTask::query()->overdue()->get());
        $this->assertCount(2, InventoryMaintenanceTask::query()->dueWithin(7)->get());
        $this->assertSame($item->id, $task->item->id);

        $log = InventoryMaintenanceLog::factory()->create([
            'inventory_item_id' => $item->id,
            'maintenance_task_id' => $task->id,
            'completed_at' => now(),
            'cost_minor' => 1250,
            'currency' => 'EUR',
        ])->refresh();

        $this->assertSame(1250, $log->cost_minor);
        $this->assertInstanceOf(CarbonInterface::class, $log->completed_at);
        $this->assertSame($task->id, $log->task?->id);
        $this->assertSame($item->id, $log->item->id);
        $this->assertSame(1, $task->logs()->count());
    }

    public function test_loans_restock_rules_and_low_stock_helpers(): void
    {
        $household = Household::factory()->create();
        $user = User::factory()->create();
        $item = InventoryItem::factory()->forHousehold($household)->create(['quantity' => 1]);
        $contact = Contact::create([
            'household_id' => $household->id,
            'display_name' => 'Neighbour',
            'type' => 'person',
        ]);

        $active = InventoryLoan::factory()->create([
            'inventory_item_id' => $item->id,
            'contact_id' => $contact->id,
            'borrower_name' => 'Neighbour',
            'quantity' => 2,
            'returned_quantity' => 0.5,
            'loaned_at' => now()->subDays(3),
            'expected_return_at' => now()->subDay(),
        ])->refresh();
        InventoryLoan::factory()->create([
            'inventory_item_id' => $item->id,
            'borrower_name' => 'Returned',
            'loaned_at' => now()->subDays(5),
            'returned_quantity' => 1,
            'returned_at' => now(),
        ]);

        $this->assertSame(1.5, $active->outstandingQuantity());
        $this->assertTrue($active->isOverdue());
        $this->assertCount(1, InventoryLoan::query()->active()->get());
        $this->assertCount(1, InventoryLoan::query()->overdue()->get());
        $this->assertSame($contact->id, $active->contact?->id);
        $this->assertSame(1, $contact->inventoryLoans()->count());
        $this->assertSame($item->id, $active->item->id);

        $list = ShoppingList::factory()->create([
            'household_id' => $household->id,
            'created_by' => $user->id,
        ]);
        $rule = InventoryRestockRule::factory()->create([
            'inventory_item_id' => $item->id,
            'min_quantity' => 2,
            'warning_threshold' => 5,
            'target_quantity' => 10,
            'default_shopping_list_id' => $list->id,
            'alerts_enabled' => true,
            'auto_add_to_shopping_list' => true,
        ])->refresh();

        $this->assertTrue($rule->alerts_enabled);
        $this->assertTrue($rule->auto_add_to_shopping_list);
        $this->assertSame(2.0, $rule->min_quantity);
        $this->assertSame(5.0, $rule->warning_threshold);
        $this->assertSame($list->id, $rule->defaultShoppingList?->id);
        $this->assertSame(1, $list->inventoryRestockRules()->count());
        $this->assertTrue($rule->triggersLowStock(2));
        $this->assertTrue($rule->triggersLowStock(5));
        $this->assertFalse($rule->triggersLowStock(6));
        $this->assertTrue($item->fresh()->isLowStock());
        $this->assertTrue($rule->triggersLowStock(0));
    }

    public function test_relations_documents_photos_activity_and_existing_model_links(): void
    {
        $household = Household::factory()->create();
        $user = User::factory()->create();
        $member = HouseholdMember::factory()->create([
            'household_id' => $household->id,
            'user_id' => $user->id,
        ]);
        $transaction = EconomicTransaction::factory()
            ->forHousehold($household)
            ->createdBy($user)
            ->shared()
            ->create();
        $item = InventoryItem::factory()->forHousehold($household)->create([
            'owner_member_id' => $member->id,
            'economic_transaction_id' => $transaction->id,
        ]);
        $related = InventoryItem::factory()->forHousehold($household)->create();
        $relation = InventoryItemRelation::factory()->create([
            'inventory_item_id' => $item->id,
            'related_item_id' => $related->id,
            'type' => InventoryRelationType::Consumable,
            'quantity' => 2,
            'replacement_interval_days' => 90,
        ])->refresh();

        $this->assertSame(InventoryRelationType::Consumable, $relation->type);
        $this->assertSame(2.0, $relation->quantity);
        $this->assertSame(90, $relation->replacement_interval_days);
        $this->assertSame($related->id, $relation->relatedItem?->id);
        $this->assertSame(1, $item->itemRelations()->count());
        $this->assertSame($member->id, $item->ownerMember?->id);
        $this->assertSame(1, $member->inventoryItems()->count());
        $this->assertSame($transaction->id, $item->economicTransaction?->id);
        $this->assertSame(1, $transaction->inventoryItems()->count());

        $economicDocument = EconomicDocument::factory()->forHousehold($household)->uploadedBy($user)->create();
        $document = InventoryDocument::factory()->create([
            'inventory_item_id' => $item->id,
            'kind' => InventoryDocumentKind::Invoice,
            'linked_document_type' => EconomicDocument::class,
            'linked_document_id' => $economicDocument->id,
        ])->refresh();

        $this->assertSame(InventoryDocumentKind::Invoice, $document->kind);
        $this->assertSame(EconomicDocument::class, $document->linked_document_type);
        $this->assertTrue($document->linkedDocument instanceof EconomicDocument);
        $this->assertSame($economicDocument->id, $document->linkedDocument?->id);
        $this->assertSame(1, $item->documents()->count());

        $photo = InventoryItemPhoto::factory()->create([
            'inventory_item_id' => $item->id,
            'is_primary' => true,
            'sort_order' => 1,
        ])->refresh();
        $this->assertTrue($photo->is_primary);
        $this->assertSame(1, $photo->sort_order);
        $this->assertSame(1, $item->photos()->count());

        $listItem = ListItem::factory()->create([
            'inventory_item_id' => $item->id,
            'custom_name' => $item->name,
        ]);
        $this->assertSame($item->id, $listItem->inventoryItem?->id);

        $activity = InventoryActivityLog::factory()->create([
            'household_id' => $household->id,
            'subject_type' => InventoryItem::class,
            'subject_id' => $item->id,
            'actor_id' => $user->id,
            'type' => 'created',
            'meta' => ['source' => 'test'],
        ])->refresh();
        $this->assertSame(['source' => 'test'], $activity->meta);
        $this->assertSame($household->id, $activity->household->id);
        $this->assertSame($user->id, $activity->actor?->id);
        $this->assertSame(1, $household->inventoryActivityLogs()->count());
        $this->assertSame(1, $item->activityLogs()->count());

        $dispatch = InventoryAlertDispatch::factory()->forHousehold($household)->create([
            'alert_key' => 'warranty:'.$item->id,
        ])->refresh();
        $this->assertSame($household->id, $dispatch->household->id);
        $this->assertInstanceOf(CarbonInterface::class, $dispatch->dispatched_at);
        $this->assertSame(1, $household->inventoryAlertDispatches()->count());
    }
}
