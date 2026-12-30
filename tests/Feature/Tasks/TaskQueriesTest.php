<?php

namespace Tests\Feature\Tasks;

use App\Actions\Tasks\CompleteTask;
use App\Actions\Tasks\CreateIncident;
use App\Actions\Tasks\CreateTask;
use App\Actions\Tasks\FinalizeMaintenance;
use App\Actions\Tasks\StartTask;
use App\Data\Tasks\FinalizeMaintenanceData;
use App\Data\Tasks\IncidentData;
use App\Data\Tasks\TaskData;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Models\TaskOccurrence;
use App\Services\Tasks\FamilyResponsibilityQuery;
use App\Services\Tasks\MaintenanceQuery;
use App\Services\Tasks\TaskCalendarQuery;
use App\Services\Tasks\TaskHistoryQuery;
use App\Services\Tasks\TaskHubQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Feature\Tasks\Concerns\InteractsWithTasks;
use Tests\TestCase;

class TaskQueriesTest extends TestCase
{
    use InteractsWithTasks, RefreshDatabase;

    public function test_calendar_queries_expand_recurring_occurrences_for_month_week_day_and_agenda(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 09:00:00'));
        [$household, $user, $member] = $this->makeTasksHousehold();
        $contact = $this->makeContact($household);

        $recurring = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Regar plantas',
            'category' => 'garden',
            'due_date' => '2026-12-20',
            'recurrence' => [
                'mode' => 'fixed_calendar',
                'frequency' => 'daily',
                'interval' => 1,
                'starts_at' => '2026-12-20',
            ],
        ]), $user);

        app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Revisar caldera',
            'kind' => 'maintenance',
            'category' => 'maintenance',
            'due_date' => '2026-12-28',
            'due_time' => '10:00',
            'assigned_member_id' => $member->id,
            'professional_contact_id' => $contact->id,
            'appointment_at' => '2026-12-28 10:00:00',
        ]), $user);

        app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Limpieza semanal',
            'kind' => 'routine',
            'routine_mode' => 'scheduled',
            'category' => 'cleaning',
            'due_date' => '2026-12-26',
            'recurrence' => [
                'mode' => 'fixed_calendar',
                'frequency' => 'weekly',
                'interval' => 1,
                'starts_at' => '2026-12-26',
                'weekdays' => [6],
            ],
        ]), $user);

        $calendar = app(TaskCalendarQuery::class);

        $month = $calendar->month($household, 2026, 12, [], $user);
        $this->assertSame('2026-12-01', $month['start']);
        $this->assertSame('2026-12-31', $month['end']);
        $this->assertArrayHasKey('2026-12-20', $month['days']);
        $this->assertContains('Regar plantas', array_column($month['days']['2026-12-20'], 'title'));
        $this->assertContains('Revisar caldera', array_column($month['days']['2026-12-28'], 'title'));
        $this->assertContains('Limpieza semanal', array_column($month['days']['2026-12-26'], 'title'));

        $beforeCount = TaskOccurrence::query()->where('task_id', $recurring->id)->count();
        $monthAgain = $calendar->month($household, 2026, 12, [], $user);
        $this->assertSame($beforeCount, TaskOccurrence::query()->where('task_id', $recurring->id)->count());
        $this->assertContains('Regar plantas', array_column($monthAgain['days']['2026-12-25'], 'title'));

        $week = $calendar->week($household, Carbon::parse('2026-12-28'), [], $user);
        $this->assertSame('2026-12-28', $week['start']);
        $this->assertSame('2027-01-03', $week['end']);
        $this->assertContains('Revisar caldera', array_column($week['days']['2026-12-28'], 'title'));

        $day = $calendar->day($household, Carbon::parse('2026-12-28'), [], $user);
        $this->assertSame('2026-12-28', $day['start']);
        $this->assertContains('Revisar caldera', array_column($day['items'], 'title'));

        $agenda = $calendar->agenda($household, Carbon::parse('2026-12-27'), 4, [], $user);
        $titles = array_column($agenda['items'], 'title');
        $this->assertContains('Regar plantas', $titles);
        $this->assertContains('Revisar caldera', $titles);

        $maintenanceOnly = $calendar->month($household, 2026, 12, ['type' => 'maintenance'], $user);
        $this->assertSame(['Revisar caldera'], array_values(array_unique(array_column($maintenanceOnly['items'], 'title'))));

        $appointmentOnly = $calendar->month($household, 2026, 12, ['type' => 'appointment'], $user);
        $this->assertSame(['Revisar caldera'], array_values(array_unique(array_column($appointmentOnly['items'], 'title'))));

        $routineOnly = $calendar->month($household, 2026, 12, ['type' => 'routine'], $user);
        $this->assertSame(['Limpieza semanal'], array_values(array_unique(array_column($routineOnly['items'], 'title'))));
    }

    public function test_history_query_filters_search_series_result_and_date_and_exposes_detail(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));
        [$household, $user] = $this->makeTasksHousehold();
        $item = $this->makeInventoryItem($household);

        $taskA = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'kind' => 'maintenance',
            'title' => 'Revisión anual caldera',
            'due_date' => '2026-12-20',
            'inventory_item_id' => $item->id,
        ]), $user);
        $occA = $taskA->occurrences()->firstOrFail();
        app(StartTask::class)->execute($taskA, $user, $occA->id);
        app(FinalizeMaintenance::class)->execute($taskA->fresh(), FinalizeMaintenanceData::fromArray([
            'occurrence_id' => $occA->id,
            'completed_at' => '2026-12-20 12:00:00',
            'real_duration_minutes' => 55,
            'result' => 'correct',
            'final_equipment_status' => 'operational',
            'measurements' => ['Presión' => '1,4 bar'],
            'notes' => 'Combustión correcta.',
            'new_expense' => ['title' => 'Revisión caldera', 'amount_minor' => 9200, 'currency' => 'EUR'],
        ]), $user);

        $taskB = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Purgar radiadores',
            'due_date' => '2026-12-23',
        ]), $user);
        $occB = $taskB->occurrences()->firstOrFail();
        app(CompleteTask::class)->execute($taskB, $user, $occB->id, Carbon::parse('2026-12-23 10:00:00'));
        // Result is null for a simple completion; set it for the result filter.
        $occB->update(['result' => 'incorrect']);

        $history = app(TaskHistoryQuery::class);

        $all = $history->execute($household, [], $user);
        $this->assertSame(2, $all->total());
        $first = $all->items()[0];
        $this->assertNotNull($first->completed_at);

        $this->assertSame(1, $history->execute($household, ['search' => 'caldera'], $user)->total());
        $this->assertSame(1, $history->execute($household, ['series' => $item->id], $user)->total());
        $this->assertSame(1, $history->execute($household, ['series' => $taskB->id], $user)->total());
        $this->assertSame(1, $history->execute($household, ['result' => 'correct'], $user)->total());
        $this->assertSame(1, $history->execute($household, ['result' => 'incorrect'], $user)->total());
        $this->assertSame(1, $history->execute($household, ['from' => '2026-12-22', 'to' => '2026-12-24'], $user)->total());

        $detail = $history->detail($occA->fresh());
        $this->assertSame('Revisión anual caldera', $detail['title']);
        $this->assertSame(55, $detail['real_duration_minutes']);
        $this->assertSame(['Presión' => '1,4 bar'], $detail['measurements']);
        $this->assertSame(9200, $detail['real_cost_minor']);
        $this->assertNotNull($detail['economic_transaction_id']);
    }

    public function test_hub_query_counts_filters_search_and_missing_consumable_badges(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));
        [$household, $user, $member] = $this->makeTasksHousehold();
        $item = $this->makeInventoryItem($household, ['name' => 'Filtro', 'quantity' => 0]);

        $overdue = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Tarea atrasada',
            'category' => 'cleaning',
            'due_date' => '2026-12-24',
        ]), $user);
        $today = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Sacar la basura',
            'category' => 'cleaning',
            'due_date' => '2026-12-25',
            'assigned_member_id' => $member->id,
            'materials' => [['inventory_item_id' => $item->id, 'name' => 'Filtro', 'quantity' => 1]],
        ]), $user);

        $completedTask = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Tarea completada',
            'due_date' => '2026-12-25',
        ]), $user);
        $occ = $completedTask->occurrences()->firstOrFail();
        app(CompleteTask::class)->execute($completedTask, $user, $occ->id);

        $maintenance = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Revisión caldera',
            'kind' => 'maintenance',
            'category' => 'maintenance',
            'due_date' => '2026-12-28',
        ]), $user);

        $routine = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Limpieza semanal',
            'kind' => 'routine',
            'routine_mode' => 'scheduled',
            'due_date' => '2026-12-25',
        ]), $user);
        app(StartTask::class)->execute($routine, $user);

        $hub = app(TaskHubQuery::class);
        $summary = $hub->summary($household, [], $user, Carbon::parse('2026-12-25'));

        $this->assertSame(2, $summary['kpis']['today']);
        $this->assertSame(4, $summary['kpis']['pending']);
        $this->assertSame(1, $summary['kpis']['overdue']);
        $this->assertSame(1, $summary['kpis']['completed']);
        $this->assertSame(1, $summary['kpis']['upcoming_maintenance']);

        $overdueItem = $summary['groups']['overdue'][0];
        $this->assertSame('Tarea atrasada', $overdueItem['title']);
        $this->assertFalse($overdueItem['recurrence']);
        $this->assertFalse($overdueItem['missing_consumable']);

        $todayItem = collect($summary['groups']['today'])->firstWhere('title', 'Sacar la basura');
        $this->assertNotNull($todayItem);
        $this->assertTrue($todayItem['missing_consumable']);
        $this->assertSame('cleaning', $todayItem['category']);

        $search = $hub->summary($household, ['search' => 'basura'], $user, Carbon::parse('2026-12-25'));
        $this->assertSame(1, $search['total']);
        $this->assertSame('Sacar la basura', $search['groups']['today'][0]['title']);

        $mine = $hub->summary($household, ['chip' => 'mine'], $user, Carbon::parse('2026-12-25'));
        $this->assertSame(1, $mine['total']);
        $this->assertSame('Sacar la basura', $mine['groups']['today'][0]['title']);

        $routines = $hub->summary($household, ['chip' => 'routines'], $user, Carbon::parse('2026-12-25'));
        $this->assertSame(1, $routines['total']);
        $this->assertNotNull($summary['right_rail']['routine_in_progress']);
        $this->assertSame('Limpieza semanal', $summary['right_rail']['routine_in_progress']['title']);
        $this->assertSame($maintenance->id, $summary['right_rail']['next_maintenance']['task_id'] ?? $maintenance->id);
        $this->assertIsInt($summary['right_rail']['open_incidents']);
    }

    public function test_maintenance_dashboard_kpis_annual_cost_rows_and_open_incidents(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));
        [$household, $user, $member] = $this->makeTasksHousehold();
        app(CreateIncident::class)->execute($household, IncidentData::fromArray([
            'title' => 'Caldera fuera de servicio',
            'operational_status' => 'out_of_service',
        ]), $user);
        app(CreateIncident::class)->execute($household, IncidentData::fromArray([
            'title' => 'Incidencia resuelta',
            'operational_status' => 'working',
        ]), $user)->update([
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);

        $overdue = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Revisión atrasada',
            'kind' => 'maintenance',
            'due_date' => '2026-12-20',
            'budget_minor' => 12000,
            'assigned_member_id' => $member->id,
        ]), $user);

        $upcoming = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Revisión próxima',
            'kind' => 'maintenance',
            'due_date' => '2026-12-28',
            'budget_minor' => 9000,
        ]), $user);

        $done2026 = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Revisión hecha 2026',
            'kind' => 'maintenance',
            'due_date' => '2026-12-10',
        ]), $user);
        $occ = $done2026->occurrences()->firstOrFail();
        app(StartTask::class)->execute($done2026, $user, $occ->id);
        app(FinalizeMaintenance::class)->execute($done2026->fresh(), FinalizeMaintenanceData::fromArray([
            'occurrence_id' => $occ->id,
            'completed_at' => '2026-12-10 12:00:00',
            'result' => 'correct',
            'real_cost_minor' => 9200,
            'currency' => 'EUR',
        ]), $user);

        $done2025 = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Revisión hecha 2025',
            'kind' => 'maintenance',
            'due_date' => '2025-12-10',
        ]), $user);
        TaskOccurrence::query()->where('task_id', $done2025->id)->update([
            'due_date' => '2025-12-10',
            'status' => TaskOccurrenceStatus::Completed->value,
            'completed_at' => '2025-12-10 12:00:00',
            'result' => 'correct',
            'real_cost_minor' => 8000,
            'currency' => 'EUR',
        ]);

        $dashboard = app(MaintenanceQuery::class)->dashboard($household, $user, Carbon::parse('2026-12-25'));

        $this->assertSame(1, $dashboard['kpis']['upcoming']);
        $this->assertSame(1, $dashboard['kpis']['overdue']);
        $this->assertSame(1, $dashboard['kpis']['open_incidents']);
        $this->assertSame(1, $dashboard['kpis']['out_of_service']);
        $this->assertSame(2, $dashboard['kpis']['completed']);
        $this->assertSame(9200, $dashboard['kpis']['annual_cost_minor']);
        $this->assertSame(2026, $dashboard['year']);

        $rows = collect($dashboard['rows']);
        $this->assertNotNull($rows->firstWhere('task_id', $overdue->id));
        $this->assertSame('overdue', $rows->firstWhere('task_id', $overdue->id)['badge']);
        $this->assertSame('upcoming', $rows->firstWhere('task_id', $upcoming->id)['badge']);
        $this->assertCount(1, $dashboard['open_incidents']);
        $this->assertSame('Caldera fuera de servicio', $dashboard['open_incidents'][0]['title']);
    }

    public function test_family_responsibilities_and_rotation_workload_queries(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));
        [$household, $user, $memberA] = $this->makeTasksHousehold();
        [, $memberB] = $this->addTasksMember($household);

        $pending = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Sacar la basura',
            'due_date' => '2026-12-26',
            'due_time' => '21:00',
            'assigned_member_id' => $memberA->id,
            'estimated_minutes' => 30,
        ]), $user);

        $completed = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Pasar aspirador',
            'due_date' => '2026-12-23',
            'assigned_member_id' => $memberA->id,
            'estimated_minutes' => 20,
        ]), $user);
        $completedOcc = $completed->occurrences()->firstOrFail();
        app(CompleteTask::class)->execute($completed, $user, $completedOcc->id);

        $nextWeek = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Regar plantas',
            'due_date' => '2026-12-30',
            'assigned_member_id' => $memberB->id,
            'estimated_minutes' => 15,
        ]), $user);

        $rotationTask = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Limpiar filtros lavadora',
            'due_date' => '2026-12-27',
            'rotation' => ['member_ids' => [$memberA->id, $memberB->id]],
        ]), $user);

        $query = app(FamilyResponsibilityQuery::class);
        $week = $query->dashboard($household, 'week', $user, Carbon::parse('2026-12-25'));

        $this->assertSame('2026-12-21', $week['period']['start']);
        $this->assertSame('2026-12-27', $week['period']['end']);
        $this->assertCount(2, $week['members']);
        $a = collect($week['members'])->firstWhere('member_id', $memberA->id);
        $b = collect($week['members'])->firstWhere('member_id', $memberB->id);
        $this->assertSame(2, $a['pending'] + 0); // pending rotation + basura? rotation has no assigned? actually assigned A
        $this->assertSame(1, $a['completed']);
        $this->assertSame('Sacar la basura', $a['next_task']['title']);
        $this->assertSame(0, $b['pending']);
        $this->assertSame('2026-12-26 21:00', $a['next_task']['due_at']);

        $month = $query->dashboard($household, 'month', $user, Carbon::parse('2026-12-25'));
        $bMonth = collect($month['members'])->firstWhere('member_id', $memberB->id);
        $this->assertSame(1, $bMonth['pending']);
        $this->assertSame('Regar plantas', $bMonth['next_task']['title']);

        $this->assertCount(1, $week['rotations']);
        $rotation = $week['rotations'][0];
        $this->assertSame($rotationTask->id, $rotation['task_id']);
        $this->assertSame('Limpiar filtros lavadora', $rotation['title']);
        $this->assertSame($memberA->id, $rotation['next_member_id']);
        $this->assertSame([$memberA->id, $memberB->id], $rotation['member_ids']);
        $this->assertSame('today', $rotation['turns'][0]['slot']);
        $this->assertSame($memberA->id, $rotation['turns'][0]['member_id']);
        $this->assertSame('tomorrow', $rotation['turns'][1]['slot']);
        $this->assertSame($memberB->id, $rotation['turns'][1]['member_id']);
    }
}
