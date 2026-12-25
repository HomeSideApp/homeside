<?php

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\CompleteInventoryMaintenanceTask;
use App\Actions\Inventory\CreateInventoryIncident;
use App\Actions\Inventory\CreateInventoryMaintenanceTask;
use App\Actions\Inventory\DeleteInventoryMaintenanceLog;
use App\Actions\Inventory\DeleteInventoryMaintenanceTask;
use App\Actions\Inventory\ResolveInventoryIncident;
use App\Actions\Inventory\UpdateInventoryIncident;
use App\Actions\Inventory\UpdateInventoryMaintenanceTask;
use App\Data\Inventory\CompleteInventoryMaintenanceData;
use App\Data\Inventory\CreateInventoryIncidentData;
use App\Data\Inventory\InventoryEconomyLinkData;
use App\Data\Inventory\InventoryMaintenanceTaskData;
use App\Data\Inventory\ResolveInventoryIncidentData;
use App\Data\Inventory\UpdateInventoryIncidentData;
use App\Enums\Inventory\InventoryIncidentImpact;
use App\Enums\Inventory\InventoryIncidentStatus;
use App\Enums\Inventory\InventoryItemCondition;
use App\Enums\Inventory\InventoryMaintenanceFrequency;
use App\Models\EconomicTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Inventory\Concerns\InteractsWithInventory;
use Tests\TestCase;

class InventoryMaintenanceAndIncidentActionsTest extends TestCase
{
    use InteractsWithInventory, RefreshDatabase;

    public function test_maintenance_task_create_update_complete_and_delete(): void
    {
        $this->travelTo(Carbon::parse('2026-01-15 10:00:00'));
        [$household, $user, $member] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Caldera']);

        $task = app(CreateInventoryMaintenanceTask::class)->execute($item, InventoryMaintenanceTaskData::fromArray([
            'name' => 'Revisar caldera',
            'frequency' => 'monthly',
            'responsible_member_id' => $member->id,
            'reminder_days_before' => 5,
        ]), $user);

        $this->assertSame('2026-02-15 10:00:00', $task->next_due_at?->toDateTimeString());
        $this->assertSame($member->id, $task->responsible_member_id);

        try {
            app(CreateInventoryMaintenanceTask::class)->execute($item, InventoryMaintenanceTaskData::fromArray([
                'name' => 'Custom sin intervalo',
                'frequency' => 'custom',
            ]), $user);
            $this->fail('Custom frequency requires interval.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('interval_value', $exception->errors());
        }

        $updated = app(UpdateInventoryMaintenanceTask::class)->execute($task, InventoryMaintenanceTaskData::fromArray([
            'name' => 'Revisar caldera 2',
            'frequency' => 'custom',
            'interval_value' => 2,
            'interval_unit' => 'week',
            'next_due_at' => '2026-02-20 10:00:00',
        ]), $user);
        $this->assertSame(InventoryMaintenanceFrequency::Custom, $updated->frequency);
        $this->assertSame('2026-02-20 10:00:00', $updated->next_due_at?->toDateTimeString());

        $log = app(CompleteInventoryMaintenanceTask::class)->execute($updated, CompleteInventoryMaintenanceData::fromArray([
            'completed_at' => '2026-02-20 09:00:00',
            'cost_minor' => 4500,
            'currency' => 'EUR',
            'notes' => 'Cambio de filtro',
        ]), $user);

        $this->assertSame(4500, $log->cost_minor);
        $this->assertSame($user->id, $log->completed_by);
        $updated->refresh();
        $this->assertSame('2026-02-20 09:00:00', $updated->last_completed_at?->toDateTimeString());
        $this->assertSame('2026-03-06 09:00:00', $updated->next_due_at?->toDateTimeString());
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'maintenance.completed', 'subject_id' => $item->id]);

        $oneTime = app(CreateInventoryMaintenanceTask::class)->execute($item, InventoryMaintenanceTaskData::fromArray([
            'name' => 'Una vez',
            'frequency' => 'one_time',
            'next_due_at' => '2026-03-01 10:00:00',
        ]), $user);
        app(CompleteInventoryMaintenanceTask::class)->execute($oneTime, CompleteInventoryMaintenanceData::fromArray([
            'completed_at' => '2026-03-01 10:00:00',
        ]), $user);
        $oneTime->refresh();
        $this->assertFalse($oneTime->is_active);
        $this->assertNull($oneTime->next_due_at);

        app(DeleteInventoryMaintenanceLog::class)->execute($log, $user);
        $this->assertDatabaseMissing('inventory_maintenance_logs', ['id' => $log->id]);

        app(DeleteInventoryMaintenanceTask::class)->execute($updated, $user);
        $this->assertDatabaseMissing('inventory_maintenance_tasks', ['id' => $updated->id]);
    }

    public function test_complete_maintenance_can_create_linked_shared_expense(): void
    {
        [$household, $user] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Lavadora', 'currency' => 'EUR']);
        $task = app(CreateInventoryMaintenanceTask::class)->execute($item, InventoryMaintenanceTaskData::fromArray([
            'name' => 'Limpieza',
            'frequency' => 'annual',
        ]), $user);

        $log = app(CompleteInventoryMaintenanceTask::class)->execute(
            $task,
            CompleteInventoryMaintenanceData::fromArray(['completed_at' => '2026-04-01 10:00:00']),
            $user,
            InventoryEconomyLinkData::fromArray([
                'new_expense' => ['title' => 'Reparación lavadora', 'amount_minor' => 5000, 'currency' => 'EUR'],
            ]),
        );

        $this->assertNotNull($log->economic_transaction_id);
        $transaction = EconomicTransaction::query()->findOrFail($log->economic_transaction_id);
        $this->assertSame($household->id, $transaction->household_id);
        $this->assertSame(5000, $transaction->amount_minor);
        $this->assertSame(5000, $log->cost_minor);
        $this->assertSame('EUR', $log->currency);
    }

    public function test_incident_create_update_resolve_and_out_of_service_effect(): void
    {
        [$household, $user] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Frigorífico', 'condition' => 'good']);

        $incident = app(CreateInventoryIncident::class)->execute($item, CreateInventoryIncidentData::fromArray([
            'title' => 'No enfría',
            'occurred_at' => '2026-05-01 10:00:00',
            'impact' => 'out_of_service',
            'description' => 'Compresor raro',
        ]), $user);

        $this->assertSame(InventoryIncidentStatus::Open, $incident->status);
        $this->assertSame($user->id, $incident->reported_by);
        $this->assertSame(InventoryItemCondition::OutOfService, $item->fresh()->effectiveCondition());

        $updated = app(UpdateInventoryIncident::class)->execute($incident, UpdateInventoryIncidentData::fromArray([
            'title' => 'No enfría (revisado)',
            'occurred_at' => '2026-05-01 10:00:00',
            'impact' => 'limited',
            'description' => 'Compresor raro',
        ]), $user);
        $this->assertSame('No enfría (revisado)', $updated->title);
        $this->assertSame('limited', $updated->impact->value);

        $resolved = app(ResolveInventoryIncident::class)->execute($updated, ResolveInventoryIncidentData::fromArray([
            'resolution_notes' => 'Cambio de compresor',
            'cost_minor' => 9000,
            'currency' => 'EUR',
        ]), $user);

        $this->assertSame(InventoryIncidentStatus::Resolved, $resolved->status);
        $this->assertNotNull($resolved->resolved_at);
        $this->assertSame('Cambio de compresor', $resolved->resolution_notes);
        $this->assertSame(9000, $resolved->cost_minor);
        $this->assertDatabaseHas('inventory_activity_log', ['type' => 'incident.resolved', 'subject_id' => $item->id]);

        try {
            app(ResolveInventoryIncident::class)->execute($resolved, ResolveInventoryIncidentData::fromArray([]), $user);
            $this->fail('Resolving twice should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('incident', $exception->errors());
        }
    }

    public function test_incident_resolution_accepts_new_expense_link(): void
    {
        [$household, $user] = $this->makeInventoryHousehold();
        $item = $this->makeItem($household, $user, ['name' => 'Horno', 'currency' => 'EUR']);
        $incident = app(CreateInventoryIncident::class)->execute($item, CreateInventoryIncidentData::fromArray([
            'title' => 'Falla',
            'impact' => 'limited',
        ]), $user);

        $resolved = app(ResolveInventoryIncident::class)->execute($incident, ResolveInventoryIncidentData::fromArray([
            'resolution_notes' => 'Reparado',
            'new_expense' => ['title' => 'Reparación horno', 'amount' => '75.50', 'currency' => 'EUR'],
        ]), $user);

        $this->assertNotNull($resolved->economic_transaction_id);
        $transaction = EconomicTransaction::query()->findOrFail($resolved->economic_transaction_id);
        $this->assertSame(7550, $transaction->amount_minor);
        $this->assertSame(7550, $resolved->cost_minor);
        $this->assertSame(InventoryIncidentImpact::Limited, $resolved->impact);
    }
}
