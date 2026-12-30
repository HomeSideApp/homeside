<?php

namespace Tests\Feature\Tasks;

use App\Actions\Tasks\ArchiveTask;
use App\Actions\Tasks\CancelTask;
use App\Actions\Tasks\CompleteTask;
use App\Actions\Tasks\CreateTask;
use App\Actions\Tasks\DuplicateTask;
use App\Actions\Tasks\PauseTask;
use App\Actions\Tasks\ReassignTask;
use App\Actions\Tasks\RescheduleTask;
use App\Actions\Tasks\ResumeTask;
use App\Actions\Tasks\StartTask;
use App\Actions\Tasks\UpdateTask;
use App\Data\Tasks\TaskData;
use App\Data\Tasks\TaskRescheduleData;
use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskRescheduleScope;
use App\Enums\Tasks\TaskState;
use App\Models\EconomicDocument;
use App\Models\Incident;
use App\Models\Task;
use App\Models\TaskOccurrence;
use App\Models\TaskTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Tasks\Concerns\InteractsWithTasks;
use Tests\TestCase;

class TaskLifecycleActionsTest extends TestCase
{
    use InteractsWithTasks, RefreshDatabase;

    public function test_unified_create_persists_all_nested_blocks_and_rolls_back_on_failure(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 09:00:00'));
        [$household, $user, $member] = $this->makeTasksHousehold();
        [$otherUser, $otherMember] = $this->addTasksMember($household);
        $location = $this->makeInventoryLocation($household);
        $item = $this->makeInventoryItem($household);
        $incident = Incident::factory()->forHousehold($household)->create(['number' => 'INC-001']);
        $contact = $this->makeContact($household);
        $transaction = $this->makeTransaction($household, $user);
        $economicDocument = EconomicDocument::factory()->forHousehold($household)->uploadedBy($user)->create([
            'original_filename' => 'presupuesto.pdf',
        ]);

        $task = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'kind' => 'maintenance',
            'routine_mode' => null,
            'title' => 'Revisar caldera Vaillant',
            'description' => 'Revisión anual preventiva',
            'category' => 'maintenance',
            'priority' => 'high',
            'state' => 'pending',
            'due_date' => '2026-12-28',
            'due_time' => '09:30',
            'assigned_member_id' => $member->id,
            'estimated_minutes' => 45,
            'execution_mode' => 'sequential',
            'recurrence' => [
                'mode' => 'fixed_calendar',
                'frequency' => 'weekly',
                'interval' => 2,
                'starts_at' => '2026-12-28',
                'weekdays' => [1, 3],
                'ends_at' => '2027-03-01',
            ],
            'rotation' => ['member_ids' => [$member->id, $otherMember->id]],
            'checklist_steps' => [
                ['title' => 'Comprobar presión', 'instructions' => 'Debe situarse entre 1,2 y 1,5 bar', 'assigned_member_id' => $member->id, 'estimated_minutes' => 10, 'is_required' => true],
                ['title' => 'Limpiar quemador', 'assigned_member_id' => $otherMember->id, 'estimated_minutes' => 20, 'is_required' => false],
            ],
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'maintenance_type' => 'preventive',
            'expected_measurement_label' => 'Presión del circuito',
            'expected_measurement_value' => '1,4',
            'expected_measurement_unit' => 'bar',
            'measurement_mandatory' => true,
            'incident_id' => $incident->id,
            'materials' => [
                ['inventory_item_id' => $item->id, 'name' => 'Junta tórica', 'quantity' => 2, 'unit' => 'unit', 'cost_minor' => 450],
            ],
            'professional_contact_id' => $contact->id,
            'appointment_at' => '2026-12-28 10:30:00',
            'budget_minor' => 12000,
            'material_cost_minor' => 1450,
            'currency' => 'EUR',
            'economic_transaction_id' => $transaction->id,
            'linked_documents' => [
                ['linked_document_type' => 'economic_document', 'linked_document_id' => $economicDocument->id, 'kind' => 'invoice', 'title' => 'Presupuesto'],
            ],
            'reminder_rules' => [
                ['offset_minutes' => 60, 'recipient_member_ids' => [$member->id, $otherMember->id]],
                ['remind_at' => '2026-12-27 18:00:00', 'recipient_member_ids' => [$member->id]],
            ],
            'save_as_template' => true,
            'template_name' => 'Revisión caldera',
        ]), $user);

        $this->assertSame(TaskKind::Maintenance, $task->kind);
        $this->assertSame($member->id, $task->assigned_member_id);
        $this->assertSame($item->id, $task->inventory_item_id);
        $this->assertSame($location->id, $task->location_id);
        $this->assertSame($incident->id, $task->incident_id);
        $this->assertSame($contact->id, $task->professional_contact_id);
        $this->assertSame($transaction->id, $task->economic_transaction_id);
        $this->assertTrue($task->measurement_mandatory);
        $this->assertSame([1, 3], $task->recurrence_weekdays);
        $this->assertSame(2, $task->recurrence_interval);
        $this->assertCount(2, $task->checklistSteps);
        $this->assertSame(['Comprobar presión', 'Limpiar quemador'], $task->checklistSteps->pluck('title')->all());
        $this->assertCount(1, $task->materials);
        $this->assertSame('Junta tórica', $task->materials->first()->name);
        $this->assertCount(2, $task->reminderRules);
        $this->assertSame(2, $task->reminderRules->first()->recipients()->count());
        $this->assertDatabaseHas('task_documents', [
            'task_id' => $task->id,
            'linked_document_type' => EconomicDocument::class,
            'linked_document_id' => $economicDocument->id,
            'kind' => 'invoice',
        ]);
        $this->assertDatabaseHas('incident_task', ['incident_id' => $incident->id, 'task_id' => $task->id]);

        $rotation = $task->rotation()->with('members')->firstOrFail();
        $this->assertSame($member->id, $rotation->next_member_id);
        $this->assertSame([$member->id, $otherMember->id], $rotation->members->pluck('household_member_id')->all());

        $occurrence = $task->occurrences()->firstOrFail();
        $this->assertSame('2026-12-28', $occurrence->due_date->toDateString());
        $this->assertSame('09:30:00', $occurrence->due_time);
        $this->assertSame($member->id, $occurrence->assigned_member_id);
        $this->assertSame(2, $occurrence->occurrenceSteps()->count());

        $template = TaskTemplate::query()->where('household_id', $household->id)->where('name', 'Revisión caldera')->firstOrFail();
        $this->assertCount(1, $template->items);

        $beforeTasks = Task::query()->where('household_id', $household->id)->count();
        $beforeOccurrences = TaskOccurrence::query()->where('household_id', $household->id)->count();

        try {
            app(CreateTask::class)->execute($household, TaskData::fromArray([
                'title' => 'Se debe revertir',
                'due_date' => '2026-12-29',
                'checklist_steps' => [['title' => 'Paso que no debe quedar']],
                'linked_documents' => [
                    ['linked_document_type' => 'economic_document', 'linked_document_id' => '00000000-0000-0000-0000-000000000000', 'kind' => 'other'],
                ],
            ]), $user);
            $this->fail('Linking a missing document should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('linked_document_id', $exception->errors());
        }

        $this->assertSame($beforeTasks, Task::query()->where('household_id', $household->id)->count());
        $this->assertSame($beforeOccurrences, TaskOccurrence::query()->where('household_id', $household->id)->count());
        $this->assertDatabaseMissing('tasks', ['title' => 'Se debe revertir']);
        $this->assertDatabaseMissing('task_checklist_steps', ['title' => 'Paso que no debe quedar']);
    }

    public function test_update_replaces_nested_state_without_orphans(): void
    {
        [$household, $user, $member] = $this->makeTasksHousehold();
        [, $otherMember] = $this->addTasksMember($household);
        $item = $this->makeInventoryItem($household);
        $task = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Limpieza semanal',
            'due_date' => '2026-12-26',
            'rotation' => ['member_ids' => [$member->id, $otherMember->id]],
            'checklist_steps' => [
                ['title' => 'Paso viejo 1', 'is_required' => true],
                ['title' => 'Paso viejo 2'],
            ],
            'materials' => [
                ['inventory_item_id' => $item->id, 'name' => 'Material viejo', 'quantity' => 1],
            ],
            'reminder_rules' => [
                ['offset_minutes' => 60, 'recipient_member_ids' => [$member->id]],
            ],
        ]), $user);
        $occurrence = $task->occurrences()->firstOrFail();
        $oldStep = $task->checklistSteps()->firstOrFail();
        $this->assertDatabaseHas('task_occurrence_steps', [
            'occurrence_id' => $occurrence->id,
            'checklist_step_id' => $oldStep->id,
        ]);

        $updated = app(UpdateTask::class)->execute($task, TaskData::fromArray([
            'title' => 'Limpieza semanal editada',
            'due_date' => '2026-12-26',
            'rotation' => ['member_ids' => [$otherMember->id]],
            'checklist_steps' => [
                ['title' => 'Paso nuevo único'],
            ],
            'materials' => [
                ['inventory_item_id' => $item->id, 'name' => 'Material nuevo', 'quantity' => 3],
            ],
            'reminder_rules' => [
                ['offset_minutes' => 15, 'recipient_member_ids' => [$otherMember->id]],
            ],
        ]), $user);

        $this->assertSame('Limpieza semanal editada', $updated->title);
        $this->assertSame(['Paso nuevo único'], $updated->checklistSteps()->pluck('title')->all());
        $this->assertSame(['Material nuevo'], $updated->materials()->pluck('name')->all());
        $this->assertSame([$otherMember->id], $updated->rotation()->firstOrFail()->members()->pluck('household_member_id')->all());
        $this->assertSame([15], $updated->reminderRules()->pluck('offset_minutes')->all());
        $this->assertDatabaseMissing('task_checklist_steps', ['id' => $oldStep->id]);
        $this->assertDatabaseMissing('task_occurrence_steps', ['checklist_step_id' => $oldStep->id]);
        $this->assertDatabaseMissing('task_rotation_members', ['household_member_id' => $member->id]);
        $this->assertDatabaseMissing('task_materials', ['name' => 'Material viejo']);
    }

    public function test_recurrence_fixed_calendar_and_after_completion_next_dates(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 09:00:00'));
        [$household, $user, $member] = $this->makeTasksHousehold();

        $fixed = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Rutina fija',
            'kind' => 'routine',
            'routine_mode' => 'scheduled',
            'assigned_member_id' => $member->id,
            'recurrence' => [
                'mode' => 'fixed_calendar',
                'frequency' => 'weekly',
                'interval' => 1,
                'starts_at' => '2026-12-28',
                'weekdays' => [1, 5],
            ],
        ]), $user);
        $first = $fixed->occurrences()->orderBy('due_date')->firstOrFail();
        $this->assertSame('2026-12-28', $first->due_date->toDateString());

        app(CompleteTask::class)->execute($fixed, $user, $first->id, Carbon::parse('2026-12-30 12:00:00'));
        $next = $fixed->occurrences()->where('status', TaskOccurrenceStatus::Pending)->orderBy('due_date')->firstOrFail();
        $this->assertSame('2027-01-01', $next->due_date->toDateString());

        $after = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Rutina tras completar',
            'assigned_member_id' => $member->id,
            'recurrence' => [
                'mode' => 'after_completion',
                'frequency' => 'daily',
                'interval' => 3,
                'starts_at' => '2026-12-20',
            ],
        ]), $user);
        $afterFirst = $after->occurrences()->orderBy('due_date')->firstOrFail();
        $this->assertSame('2026-12-20', $afterFirst->due_date->toDateString());

        app(CompleteTask::class)->execute($after, $user, $afterFirst->id, Carbon::parse('2026-12-26 10:00:00'));
        $afterNext = $after->occurrences()->where('status', TaskOccurrenceStatus::Pending)->orderBy('due_date')->firstOrFail();
        $this->assertSame('2026-12-29', $afterNext->due_date->toDateString());

        $ending = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Serie que termina',
            'recurrence' => [
                'mode' => 'fixed_calendar',
                'frequency' => 'daily',
                'interval' => 1,
                'starts_at' => '2026-12-30',
                'ends_at' => '2026-12-30',
            ],
        ]), $user);
        $endingFirst = $ending->occurrences()->firstOrFail();
        app(CompleteTask::class)->execute($ending, $user, $endingFirst->id, Carbon::parse('2026-12-30 12:00:00'));
        $this->assertSame(0, $ending->occurrences()->where('status', TaskOccurrenceStatus::Pending)->count());
        $this->assertSame(TaskState::Completed, $ending->fresh()->state);
    }

    public function test_reschedule_single_preserves_other_occurrences_and_future_shifts_them(): void
    {
        [$household, $user] = $this->makeTasksHousehold();
        $task = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Regar plantas',
            'due_date' => '2026-12-28',
            'recurrence' => [
                'mode' => 'fixed_calendar',
                'frequency' => 'weekly',
                'interval' => 1,
                'starts_at' => '2026-12-21',
            ],
        ]), $user);

        $past = TaskOccurrence::factory()->forTask($task)->create([
            'due_date' => '2026-12-21', 'original_due_date' => '2026-12-21', 'status' => TaskOccurrenceStatus::Completed, 'completed_at' => '2026-12-21 10:00:00',
        ]);
        $target = $task->occurrences()->where('status', TaskOccurrenceStatus::Pending)->orderBy('due_date')->firstOrFail();
        $later = TaskOccurrence::factory()->forTask($task)->create([
            'due_date' => '2027-01-04', 'original_due_date' => '2027-01-04',
        ]);

        $single = app(RescheduleTask::class)->execute($task, TaskRescheduleData::fromArray([
            'occurrence_id' => $target->id,
            'due_date' => '2026-12-29',
            'due_time' => '18:00',
            'scope' => 'single',
        ]), $user);

        $this->assertSame('2026-12-29', $single->fresh()->due_date->toDateString());
        $this->assertSame('2026-12-28', $single->fresh()->original_due_date->toDateString());
        $this->assertSame(TaskRescheduleScope::Single, $single->fresh()->reschedule_scope);
        $this->assertSame('2027-01-04', $later->fresh()->due_date->toDateString());
        $this->assertSame('2026-12-28', $task->fresh()->due_date?->toDateString());

        $future = app(RescheduleTask::class)->execute($task, TaskRescheduleData::fromArray([
            'occurrence_id' => $target->id,
            'due_date' => '2026-12-30',
            'due_time' => '18:00',
            'scope' => 'future',
        ]), $user);

        $this->assertSame('2026-12-30', $future->fresh()->due_date->toDateString());
        $this->assertSame(TaskRescheduleScope::Future, $future->fresh()->reschedule_scope);
        $this->assertSame('2027-01-05', $later->fresh()->due_date->toDateString());
        $this->assertSame('2026-12-21', $past->fresh()->due_date->toDateString());
        $this->assertSame('2026-12-30', $task->fresh()->due_date?->toDateString());
    }

    public function test_rotation_advances_on_completion_and_reassignment(): void
    {
        [$household, $user, $member] = $this->makeTasksHousehold();
        [, $second] = $this->addTasksMember($household);
        [, $third] = $this->addTasksMember($household);

        $task = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Sacar la basura',
            'due_date' => '2026-12-26',
            'recurrence' => ['mode' => 'fixed_calendar', 'frequency' => 'daily', 'interval' => 1, 'starts_at' => '2026-12-26'],
            'rotation' => ['member_ids' => [$member->id, $second->id, $third->id]],
        ]), $user);

        $this->assertSame($member->id, $task->fresh()->assigned_member_id);
        $first = $task->occurrences()->firstOrFail();
        $this->assertSame($member->id, $first->assigned_member_id);

        app(CompleteTask::class)->execute($task, $user, $first->id, Carbon::parse('2026-12-26 20:00:00'));
        $task->refresh();
        $this->assertSame($second->id, $task->assigned_member_id);
        $this->assertSame($second->id, $task->rotation()->firstOrFail()->next_member_id);
        $next = $task->occurrences()->where('status', TaskOccurrenceStatus::Pending)->firstOrFail();
        $this->assertSame($second->id, $next->assigned_member_id);

        app(ReassignTask::class)->execute($task, $member->id, $user);
        $this->assertSame($member->id, $task->fresh()->assigned_member_id);
        $this->assertSame($member->id, $task->rotation()->firstOrFail()->next_member_id);
        $this->assertSame($member->id, $next->fresh()->assigned_member_id);

        app(CompleteTask::class)->execute($task->fresh(), $user, $next->id, Carbon::parse('2026-12-27 20:00:00'));
        $this->assertSame($second->id, $task->fresh()->assigned_member_id);
        $this->assertSame($second->id, $task->rotation()->firstOrFail()->next_member_id);
    }

    public function test_lifecycle_start_pause_resume_complete_archive_cancel_duplicate(): void
    {
        [$household, $user, $member] = $this->makeTasksHousehold();

        $task = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Tarea sencilla',
            'due_date' => '2026-12-26',
            'assigned_member_id' => $member->id,
            'checklist_steps' => [['title' => 'Primer paso'], ['title' => 'Segundo paso']],
        ]), $user);

        $started = app(StartTask::class)->execute($task, $user);
        $this->assertSame(TaskOccurrenceStatus::InProgress, $started->status);
        $this->assertNotNull($started->started_at);
        $this->assertSame(TaskState::InProgress, $task->fresh()->state);

        $paused = app(PauseTask::class)->execute($task->fresh(), $user);
        $this->assertSame(TaskOccurrenceStatus::Paused, $paused->status);
        $this->assertNotNull($paused->paused_at);
        $this->assertSame(TaskState::Waiting, $task->fresh()->state);
        $this->assertNotNull($task->fresh()->paused_at);

        $resumed = app(ResumeTask::class)->execute($task->fresh(), $user);
        $this->assertSame(TaskOccurrenceStatus::InProgress, $resumed->status);
        $this->assertNull($resumed->paused_at);
        $this->assertSame(TaskState::InProgress, $task->fresh()->state);

        $completed = app(CompleteTask::class)->execute($task->fresh(), $user, $resumed->id);
        $this->assertSame(TaskOccurrenceStatus::Completed, $completed->status);
        $this->assertNotNull($completed->completed_at);
        $this->assertSame($member->id, $completed->completed_by_member_id);
        $this->assertSame(TaskState::Completed, $task->fresh()->state);
        $this->assertNotNull($task->fresh()->completed_at);

        $duplicate = app(DuplicateTask::class)->execute($task->fresh(), $user);
        $this->assertNotSame($task->id, $duplicate->id);
        $this->assertSame(TaskState::Pending, $duplicate->state);
        $this->assertSame('Tarea sencilla', $duplicate->title);
        $this->assertCount(2, $duplicate->checklistSteps);
        $this->assertSame(1, $duplicate->occurrences()->count());

        $archived = app(ArchiveTask::class)->execute($duplicate, $user);
        $this->assertSame(TaskState::Archived, $archived->state);
        $this->assertNotNull($archived->archived_at);

        $second = app(CreateTask::class)->execute($household, TaskData::fromArray(['title' => 'A cancelar', 'due_date' => '2026-12-26']), $user);
        $cancelled = app(CancelTask::class)->execute($second, $user);
        $this->assertSame(TaskState::Cancelled, $cancelled->state);
        $this->assertSame(0, $second->occurrences()->where('status', TaskOccurrenceStatus::Pending)->count());
    }
}
