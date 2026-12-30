<?php

namespace Tests\Feature\Tasks;

use App\Actions\Tasks\CreateTask;
use App\Actions\Tasks\FinalizeMaintenance;
use App\Actions\Tasks\PauseTaskExecution;
use App\Actions\Tasks\ResumeTaskExecution;
use App\Actions\Tasks\StartTask;
use App\Actions\Tasks\StartTaskExecution;
use App\Data\Tasks\FinalizeMaintenanceData;
use App\Data\Tasks\TaskData;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskState;
use App\Models\EconomicDocument;
use App\Models\EconomicTransaction;
use App\Models\Task;
use App\Models\TaskDocument;
use App\Models\TaskOccurrence;
use App\Models\TaskOccurrenceMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Tasks\Concerns\InteractsWithTasks;
use Tests\TestCase;

class MaintenanceFinalizeTest extends TestCase
{
    use InteractsWithTasks, RefreshDatabase;

    public function test_finalize_records_execution_consumes_stock_links_expense_and_creates_next_occurrence_idempotently(): void
    {
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));
        [$household, $user, $member] = $this->makeTasksHousehold();
        $location = $this->makeInventoryLocation($household);
        $item = $this->makeInventoryItem($household, ['name' => 'Junta tórica', 'quantity' => 5, 'currency' => 'EUR']);
        $economicDocument = EconomicDocument::factory()->forHousehold($household)->uploadedBy($user)->create([
            'original_filename' => 'Certificado_Revision.pdf',
        ]);

        $task = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'kind' => 'maintenance',
            'title' => 'Revisar la caldera Vaillant',
            'category' => 'maintenance',
            'due_date' => '2026-12-25',
            'due_time' => '09:00',
            'assigned_member_id' => $member->id,
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'maintenance_type' => 'preventive',
            'expected_measurement_label' => 'Presión del circuito',
            'measurement_mandatory' => true,
            'recurrence' => [
                'mode' => 'fixed_calendar',
                'frequency' => 'yearly',
                'interval' => 1,
                'starts_at' => '2026-12-25',
            ],
            'materials' => [[
                'inventory_item_id' => $item->id,
                'name' => 'Junta tórica',
                'quantity' => 2,
                'unit' => 'unit',
                'cost_minor' => 450,
                'currency' => 'EUR',
            ]],
        ]), $user);

        $occurrence = $task->occurrences()->firstOrFail();
        $taskMaterial = $task->materials()->firstOrFail();

        $started = app(StartTaskExecution::class)->execute($task, $user, $occurrence->id);
        $this->assertSame(TaskOccurrenceStatus::InProgress, $started->status);
        $this->assertSame(5.0, $item->fresh()->quantity);

        $paused = app(PauseTaskExecution::class)->execute($task->fresh(), $user, $occurrence->id);
        $this->assertSame(TaskOccurrenceStatus::Paused, $paused->status);
        app(ResumeTaskExecution::class)->execute($task->fresh(), $user, $occurrence->id);
        $this->assertSame(5.0, $item->fresh()->quantity);

        $result = app(FinalizeMaintenance::class)->execute($task->fresh(), FinalizeMaintenanceData::fromArray([
            'occurrence_id' => $occurrence->id,
            'completed_at' => '2026-12-25 11:00:00',
            'completed_by_member_id' => $member->id,
            'real_duration_minutes' => 55,
            'result' => 'correct',
            'final_equipment_status' => 'operational',
            'measurements' => ['Presión del circuito' => '1,4 bar'],
            'notes' => 'Quemador limpio y combustión correcta.',
            'paid_by_member_id' => $member->id,
            'new_expense' => [
                'title' => 'Revisión caldera Vaillant',
                'amount_minor' => 9200,
                'currency' => 'EUR',
            ],
            'materials' => [[
                'task_material_id' => $taskMaterial->id,
                'inventory_item_id' => $item->id,
                'name' => 'Junta tórica',
                'quantity' => 2,
                'unit' => 'unit',
                'cost_minor' => 450,
                'currency' => 'EUR',
            ]],
            'documents' => [
                UploadedFile::fake()->create('factura.pdf', 100, 'application/pdf'),
            ],
            'document_meta' => [
                ['kind' => 'invoice', 'title' => 'Factura Vaillant'],
            ],
            'linked_documents' => [[
                'linked_document_type' => 'economic_document',
                'linked_document_id' => $economicDocument->id,
                'kind' => 'certificate',
                'title' => 'Certificado revisión',
            ]],
            'create_follow_up' => true,
            'follow_up_title' => 'Seguimiento caldera',
            'follow_up_due_date' => '2026-12-26',
        ]), $user);

        $occurrence->refresh();
        $this->assertSame(TaskOccurrenceStatus::Completed, $occurrence->status);
        $this->assertSame('2026-12-25 11:00:00', $occurrence->completed_at?->toDateTimeString());
        $this->assertSame($member->id, $occurrence->completed_by_member_id);
        $this->assertSame(55, $occurrence->real_duration_minutes);
        $this->assertSame('correct', $occurrence->result?->value);
        $this->assertSame('operational', $occurrence->final_equipment_status);
        $this->assertSame(['Presión del circuito' => '1,4 bar'], $occurrence->measurements);
        $this->assertSame(9200, $occurrence->real_cost_minor);
        $this->assertSame('EUR', $occurrence->currency);
        $this->assertSame($member->id, $occurrence->paid_by_member_id);
        $this->assertNotNull($occurrence->economic_transaction_id);

        $transaction = EconomicTransaction::query()->findOrFail($occurrence->economic_transaction_id);
        $this->assertSame(9200, $transaction->amount_minor);
        $this->assertSame($household->id, $transaction->household_id);
        $this->assertSame(1, EconomicTransaction::query()->where('household_id', $household->id)->count());
        $this->assertSame($transaction->id, $task->fresh()->economic_transaction_id);

        $this->assertSame(3.0, $item->fresh()->quantity);
        $usage = TaskOccurrenceMaterial::query()->where('occurrence_id', $occurrence->id)->firstOrFail();
        $this->assertSame($item->id, $usage->inventory_item_id);
        $this->assertSame(2.0, $usage->quantity);
        $this->assertNotNull($usage->stock_discounted_at);

        $documents = TaskDocument::query()->where('task_id', $task->id)->where('occurrence_id', $occurrence->id)->get();
        $this->assertCount(2, $documents);
        $uploaded = $documents->firstWhere('linked_document_id', null);
        $this->assertNotNull($uploaded);
        $this->assertSame('Factura Vaillant', $uploaded->title);
        $this->assertTrue(Storage::disk('local')->exists((string) $uploaded->path));

        $this->assertNotNull($result->nextOccurrence);
        $this->assertSame('2027-12-25', $result->nextOccurrence?->due_date->toDateString());
        $this->assertSame('2027-12-25', $result->nextRecurrenceDate?->toDateString());
        $this->assertSame(1, $task->occurrences()->where('status', TaskOccurrenceStatus::Pending)->count());
        $this->assertSame(1, $task->fresh()->rotation()->count() + 1); // no rotation configured
        $this->assertNotNull($result->followUpTask);
        $this->assertSame('Seguimiento caldera', $result->followUpTask?->title);
        $this->assertSame('2026-12-26', $result->followUpTask?->due_date?->toDateString());
        $this->assertSame($item->id, $result->followUpTask?->inventory_item_id);
        $this->assertSame(TaskState::Pending, $result->followUpTask?->state);

        $transactionsBefore = EconomicTransaction::query()->count();
        $documentsBefore = TaskDocument::query()->count();
        $followUpsBefore = Task::query()->where('title', 'Seguimiento caldera')->count();
        $pendingBefore = TaskOccurrence::query()->where('task_id', $task->id)->where('status', TaskOccurrenceStatus::Pending)->count();

        $second = app(FinalizeMaintenance::class)->execute($task->fresh(), FinalizeMaintenanceData::fromArray([
            'occurrence_id' => $occurrence->id,
            'completed_at' => '2026-12-25 11:05:00',
            'result' => 'correct',
            'measurements' => ['Presión del circuito' => '1,4 bar'],
            'new_expense' => ['title' => 'Duplicado', 'amount_minor' => 9200, 'currency' => 'EUR'],
            'materials' => [[
                'task_material_id' => $taskMaterial->id,
                'inventory_item_id' => $item->id,
                'name' => 'Junta tórica',
                'quantity' => 2,
                'unit' => 'unit',
            ]],
            'create_follow_up' => true,
            'follow_up_title' => 'Seguimiento caldera',
        ]), $user);

        $this->assertSame($occurrence->id, $second->occurrence->id);
        $this->assertSame(3.0, $item->fresh()->quantity);
        $this->assertSame($transactionsBefore, EconomicTransaction::query()->count());
        $this->assertSame($documentsBefore, TaskDocument::query()->count());
        $this->assertSame($followUpsBefore, Task::query()->where('title', 'Seguimiento caldera')->count());
        $this->assertSame($pendingBefore, TaskOccurrence::query()->where('task_id', $task->id)->where('status', TaskOccurrenceStatus::Pending)->count());
    }

    public function test_finalize_with_insufficient_stock_rolls_back_and_does_not_discount(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));
        [$household, $user] = $this->makeTasksHousehold();
        $item = $this->makeInventoryItem($household, ['name' => 'Filtro', 'quantity' => 1, 'currency' => 'EUR']);
        $task = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'kind' => 'maintenance',
            'title' => 'Cambiar filtro',
            'due_date' => '2026-12-25',
            'inventory_item_id' => $item->id,
            'materials' => [
                ['inventory_item_id' => $item->id, 'name' => 'Filtro', 'quantity' => 2, 'unit' => 'unit'],
            ],
        ]), $user);
        $occurrence = $task->occurrences()->firstOrFail();
        $taskMaterial = $task->materials()->firstOrFail();
        app(StartTask::class)->execute($task, $user, $occurrence->id);

        $transactionsBefore = EconomicTransaction::query()->count();

        try {
            app(FinalizeMaintenance::class)->execute($task->fresh(), FinalizeMaintenanceData::fromArray([
                'occurrence_id' => $occurrence->id,
                'completed_at' => '2026-12-25 11:00:00',
                'result' => 'correct',
                'new_expense' => ['title' => 'Filtro', 'amount_minor' => 1500, 'currency' => 'EUR'],
                'materials' => [[
                    'task_material_id' => $taskMaterial->id,
                    'inventory_item_id' => $item->id,
                    'name' => 'Filtro',
                    'quantity' => 2,
                    'unit' => 'unit',
                ]],
            ]), $user);
            $this->fail('Insufficient stock should abort the finalization.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertSame(1.0, $item->fresh()->quantity);
        $this->assertSame(TaskOccurrenceStatus::InProgress, $occurrence->fresh()->status);
        $this->assertSame($transactionsBefore, EconomicTransaction::query()->count());
        $this->assertSame(0, TaskOccurrenceMaterial::query()->where('occurrence_id', $occurrence->id)->whereNotNull('stock_discounted_at')->count());
    }

    public function test_finalize_requires_mandatory_measurement(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));
        [$household, $user] = $this->makeTasksHousehold();
        $task = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'kind' => 'maintenance',
            'title' => 'Revisar presión',
            'due_date' => '2026-12-25',
            'expected_measurement_label' => 'Presión',
            'measurement_mandatory' => true,
        ]), $user);
        $occurrence = $task->occurrences()->firstOrFail();
        app(StartTask::class)->execute($task, $user, $occurrence->id);

        try {
            app(FinalizeMaintenance::class)->execute($task->fresh(), FinalizeMaintenanceData::fromArray([
                'occurrence_id' => $occurrence->id,
                'completed_at' => '2026-12-25 11:00:00',
                'result' => 'correct',
            ]), $user);
            $this->fail('Mandatory measurement should be required.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('measurements', $exception->errors());
        }

        $this->assertSame(TaskOccurrenceStatus::InProgress, $occurrence->fresh()->status);
    }
}
