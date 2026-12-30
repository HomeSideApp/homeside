<?php

namespace Tests\Feature\Tasks;

use App\Actions\Tasks\CreateTask;
use App\Actions\Tasks\CreateTasksFromTemplate;
use App\Actions\Tasks\CreateTaskTemplate;
use App\Actions\Tasks\DeleteTaskTemplate;
use App\Actions\Tasks\PreviewTaskTemplate;
use App\Actions\Tasks\SaveTaskAsTemplate;
use App\Actions\Tasks\UpdateTaskTemplate;
use App\Data\Tasks\TaskData;
use App\Data\Tasks\TaskTemplateData;
use App\Enums\RecurrenceFrequency;
use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskState;
use App\Models\Task;
use App\Models\TaskTemplate;
use App\Models\TaskTemplateItem;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Feature\Tasks\Concerns\InteractsWithTasks;
use Tests\TestCase;

class TaskTemplatesTest extends TestCase
{
    use InteractsWithTasks, RefreshDatabase;

    public function test_household_template_crud_preview_overrides_and_create_tasks(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));
        [$household, $user, $member] = $this->makeTasksHousehold();
        [, $otherMember] = $this->addTasksMember($household);
        $item = $this->makeInventoryItem($household);
        $location = $this->makeInventoryLocation($household);
        $contact = $this->makeContact($household);

        $template = app(CreateTaskTemplate::class)->execute($household, TaskTemplateData::fromArray([
            'name' => 'Preparación para el invierno',
            'description' => '5 tareas coordinadas para el invierno.',
            'category' => 'maintenance',
            'suggested_frequency' => 'Anual (octubre)',
            'recurrence_frequency' => 'yearly',
            'recurrence_interval' => 1,
            'items' => [
                [
                    'kind' => 'maintenance',
                    'title' => 'Revisar la caldera',
                    'description' => 'Revisión anual preventiva',
                    'category' => 'maintenance',
                    'priority' => 'high',
                    'maintenance_type' => 'preventive',
                    'estimated_minutes' => 30,
                    'inventory_item_id' => $item->id,
                    'location_id' => $location->id,
                    'professional_contact_id' => $contact->id,
                    'steps' => ['Comprobar presión', 'Limpiar filtro'],
                ],
                [
                    'kind' => 'task',
                    'title' => 'Limpiar canalones',
                    'category' => 'garden',
                    'priority' => 'normal',
                    'estimated_minutes' => 45,
                    'steps' => ['Retirar hojas'],
                ],
            ],
        ]), $user);

        $this->assertSame($household->id, $template->household_id);
        $this->assertSame(RecurrenceFrequency::Yearly, $template->recurrence_frequency);
        $this->assertSame(1, $template->recurrence_interval);
        $this->assertCount(2, $template->items);
        $firstItem = $template->items[0];
        $secondItem = $template->items[1];
        $this->assertSame(['Comprobar presión', 'Limpiar filtro'], $firstItem->steps);

        $preview = app(PreviewTaskTemplate::class)->execute($template, [
            'starts_at' => '2027-01-10',
            'assigned_member_id' => $otherMember->id,
            'items' => [
                ['id' => $firstItem->id, 'enabled' => true, 'assigned_member_id' => $member->id, 'professional_contact_id' => $contact->id],
                ['id' => $secondItem->id, 'enabled' => false],
            ],
        ], $user);

        $this->assertSame('2027-01-10', $preview['starts_at']);
        $this->assertSame(1, $preview['enabled_count']);
        $this->assertFalse($preview['items'][1]['enabled']);
        $this->assertSame($member->id, $preview['items'][0]['assigned_member_id']);
        $this->assertSame('Revisar la caldera', $preview['items'][0]['title']);
        $this->assertSame('yearly', $preview['recurrence_frequency']);
        $this->assertSame(2, TaskTemplateItem::query()->where('template_id', $template->id)->count());

        $tasks = app(CreateTasksFromTemplate::class)->execute($template, $user, [
            'starts_at' => '2027-01-10',
            'assigned_member_id' => $otherMember->id,
            'items' => [
                ['id' => $firstItem->id, 'enabled' => true, 'assigned_member_id' => $member->id],
                ['id' => $secondItem->id, 'enabled' => false],
            ],
        ]);

        $this->assertCount(1, $tasks);
        $created = $tasks[0];
        $this->assertSame('Revisar la caldera', $created->title);
        $this->assertSame(TaskKind::Maintenance, $created->kind);
        $this->assertSame($template->id, $created->template_id);
        $this->assertSame($member->id, $created->assigned_member_id);
        $this->assertSame($item->id, $created->inventory_item_id);
        $this->assertSame($location->id, $created->location_id);
        $this->assertSame($contact->id, $created->professional_contact_id);
        $this->assertSame(RecurrenceFrequency::Yearly, $created->recurrence_frequency);
        $this->assertSame(['Comprobar presión', 'Limpiar filtro'], $created->checklistSteps()->pluck('title')->all());
        $this->assertSame('2027-01-10', $created->occurrences()->firstOrFail()->due_date->toDateString());
        $this->assertSame(TaskState::Pending, $created->state);

        $updated = app(UpdateTaskTemplate::class)->execute($template, TaskTemplateData::fromArray([
            'name' => 'Invierno editado',
            'category' => 'maintenance',
            'recurrence_frequency' => 'yearly',
            'recurrence_interval' => 2,
            'items' => [[
                'kind' => 'task',
                'title' => 'Revisar humedades',
                'steps' => ['Revisar esquinas'],
            ]],
        ]), $user);
        $this->assertSame('Invierno editado', $updated->name);
        $this->assertSame(2, $updated->recurrence_interval);
        $this->assertSame(['Revisar humedades'], $updated->items()->pluck('title')->all());
        $this->assertDatabaseMissing('task_template_items', ['id' => $firstItem->id]);
        $this->assertDatabaseMissing('task_template_items', ['id' => $secondItem->id]);

        $all = app(CreateTasksFromTemplate::class)->execute($updated, $user, ['starts_at' => '2027-02-01']);
        $this->assertCount(1, $all);
        $this->assertSame('Revisar humedades', $all[0]->title);

        app(DeleteTaskTemplate::class)->execute($updated, $user);
        $this->assertDatabaseMissing('task_templates', ['id' => $updated->id]);
        $this->assertDatabaseMissing('task_template_items', ['template_id' => $updated->id]);
    }

    public function test_save_task_as_template_and_household_scoping(): void
    {
        [$household, $user, $member] = $this->makeTasksHousehold();
        $item = $this->makeInventoryItem($household);
        $location = $this->makeInventoryLocation($household);
        $contact = $this->makeContact($household);

        $task = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Limpieza profunda nevera',
            'description' => 'Revisar caducidades y limpiar baldas.',
            'category' => 'cleaning',
            'priority' => 'normal',
            'estimated_minutes' => 40,
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'professional_contact_id' => $contact->id,
            'assigned_member_id' => $member->id,
            'recurrence' => ['mode' => 'fixed_calendar', 'frequency' => 'monthly', 'interval' => 1, 'starts_at' => '2026-12-25'],
            'checklist_steps' => [
                ['title' => 'Revisar caducidades'],
                ['title' => 'Limpiar baldas'],
            ],
        ]), $user);

        $template = app(SaveTaskAsTemplate::class)->execute($task->fresh(), $user, 'Limpieza nevera');
        $this->assertSame('Limpieza nevera', $template->name);
        $this->assertSame($household->id, $template->household_id);
        $this->assertSame(RecurrenceFrequency::Monthly, $template->recurrence_frequency);
        $this->assertSame(1, $template->recurrence_interval);
        $itemTemplate = $template->items()->firstOrFail();
        $this->assertSame('Limpieza profunda nevera', $itemTemplate->title);
        $this->assertSame(['Revisar caducidades', 'Limpiar baldas'], $itemTemplate->steps);
        $this->assertSame($item->id, $itemTemplate->inventory_item_id);
        $this->assertSame($location->id, $itemTemplate->location_id);
        $this->assertSame($contact->id, $itemTemplate->professional_contact_id);

        $updated = app(SaveTaskAsTemplate::class)->execute(
            $task->fresh(),
            $user,
            'Limpieza nevera v2',
            'Versión actualizada',
            null,
            $template,
        );
        $this->assertSame($template->id, $updated->id);
        $this->assertSame('Limpieza nevera v2', $updated->name);
        $this->assertSame(1, $updated->items()->count());
        $this->assertSame(1, TaskTemplate::query()->where('household_id', $household->id)->count());

        [$otherHousehold, $otherUser] = $this->makeTasksHousehold();
        try {
            app(PreviewTaskTemplate::class)->execute($updated, [], $otherUser);
            $this->fail('Another household must not preview this template.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }
        try {
            app(CreateTasksFromTemplate::class)->execute($updated, $otherUser);
            $this->fail('Another household must not create tasks from this template.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }
        $this->assertSame(0, Task::query()->where('household_id', $otherHousehold->id)->count());
    }
}
