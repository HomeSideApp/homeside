<?php

namespace Tests\Feature\Tasks;

use App\Actions\Tasks\CompleteTask;
use App\Actions\Tasks\CreateIncident;
use App\Actions\Tasks\CreateTask;
use App\Actions\Tasks\CreateTaskComment;
use App\Actions\Tasks\DeleteIncident;
use App\Actions\Tasks\LinkCorrectiveTask;
use App\Actions\Tasks\ResolveIncident;
use App\Actions\Tasks\StartTask;
use App\Actions\Tasks\UnlinkCorrectiveTask;
use App\Actions\Tasks\UpdateIncident;
use App\Data\Tasks\IncidentData;
use App\Data\Tasks\ResolveIncidentData;
use App\Data\Tasks\TaskCommentData;
use App\Data\Tasks\TaskData;
use App\Enums\IncidentOperationalStatus;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskMaintenanceType;
use App\Models\EconomicTransaction;
use App\Models\IncidentPhoto;
use App\Models\IncidentStatusHistory;
use App\Services\Tasks\TaskCommentQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Tasks\Concerns\InteractsWithTasks;
use Tests\TestCase;

class IncidentsAndCommentsTest extends TestCase
{
    use InteractsWithTasks, RefreshDatabase;

    public function test_incident_create_numbers_history_photos_corrective_task_and_explicit_resolve(): void
    {
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));
        [$household, $user, $member] = $this->makeTasksHousehold();
        $location = $this->makeInventoryLocation($household);
        $item = $this->makeInventoryItem($household);

        $incident = app(CreateIncident::class)->execute($household, IncidentData::fromArray([
            'title' => 'Presión irregular en caldera',
            'description' => 'La aguja oscila por debajo de 1 bar.',
            'detected_on' => '2026-12-22',
            'severity' => 'high',
            'operational_status' => 'partial',
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
            'photos' => [UploadedFile::fake()->image('manometro.jpg', 40, 40)],
            'create_corrective_task' => true,
            'corrective_task' => [
                'title' => 'Purgar radiadores y rellenar circuito',
                'priority' => 'high',
                'assigned_member_id' => $member->id,
                'estimated_minutes' => 20,
            ],
        ]), $user);

        $this->assertSame('INC-001', $incident->number);
        $this->assertSame(IncidentStatus::Open, $incident->status);
        $this->assertSame(IncidentSeverity::High, $incident->severity);
        $this->assertSame(IncidentOperationalStatus::Partial, $incident->operational_status);
        $this->assertSame($member->id, $incident->created_by_member_id);
        $this->assertSame('2026-12-22', $incident->detected_on->toDateString());
        $this->assertSame($item->id, $incident->inventory_item_id);
        $this->assertSame($location->id, $incident->location_id);

        $photo = IncidentPhoto::query()->where('incident_id', $incident->id)->firstOrFail();
        $this->assertTrue(Storage::disk('local')->exists($photo->path));
        $history = IncidentStatusHistory::query()->where('incident_id', $incident->id)->orderBy('created_at')->get();
        $this->assertCount(1, $history);
        $this->assertSame(IncidentOperationalStatus::Partial, $history->first()->operational_status);
        $this->assertSame(IncidentStatus::Open, $history->first()->status);

        $this->assertCount(1, $incident->tasks);
        $corrective = $incident->tasks->first();
        $this->assertSame('Purgar radiadores y rellenar circuito', $corrective->title);
        $this->assertSame(TaskKind::Maintenance, $corrective->kind);
        $this->assertSame(TaskMaintenanceType::Corrective, $corrective->maintenance_type);
        $this->assertSame($incident->id, $corrective->incident_id);
        $this->assertSame($item->id, $corrective->inventory_item_id);
        $this->assertSame($location->id, $corrective->location_id);
        $this->assertDatabaseHas('incident_task', ['incident_id' => $incident->id, 'task_id' => $corrective->id]);

        $second = app(CreateIncident::class)->execute($household, IncidentData::fromArray([
            'title' => 'Goteo en llave de paso',
            'detected_on' => '2026-12-25',
            'severity' => 'low',
            'operational_status' => 'working',
        ]), $user);
        $this->assertSame('INC-002', $second->number);

        [$otherHousehold, $otherUser] = $this->makeTasksHousehold();
        $otherIncident = app(CreateIncident::class)->execute($otherHousehold, IncidentData::fromArray([
            'title' => 'Otra casa',
        ]), $otherUser);
        $this->assertSame('INC-001', $otherIncident->number);

        $correctiveOccurrence = $corrective->occurrences()->firstOrFail();
        app(StartTask::class)->execute($corrective, $user, $correctiveOccurrence->id);
        app(CompleteTask::class)->execute($corrective->fresh(), $user, $correctiveOccurrence->id);
        $this->assertSame(IncidentStatus::Open, $incident->fresh()->status);
        $this->assertNull($incident->fresh()->resolved_at);

        $updated = app(UpdateIncident::class)->execute($incident->fresh(), IncidentData::fromArray([
            'title' => 'Presión irregular en caldera (revisada)',
            'description' => 'La aguja oscila por debajo de 0,9 bar.',
            'detected_on' => '2026-12-22',
            'severity' => 'critical',
            'operational_status' => 'out_of_service',
            'inventory_item_id' => $item->id,
            'location_id' => $location->id,
        ]), $user);

        $this->assertSame('Presión irregular en caldera (revisada)', $updated->title);
        $this->assertSame(IncidentSeverity::Critical, $updated->severity);
        $this->assertSame(IncidentOperationalStatus::OutOfService, $updated->operational_status);
        $this->assertSame(2, IncidentStatusHistory::query()->where('incident_id', $incident->id)->count());

        $resolved = app(ResolveIncident::class)->execute($updated, ResolveIncidentData::fromArray([
            'resolution_notes' => 'Cambio de junta y purga del circuito.',
            'resolved_at' => '2026-12-25 12:00:00',
            'operational_status' => 'working',
            'new_expense' => ['title' => 'Reparación caldera', 'amount_minor' => 9200, 'currency' => 'EUR'],
        ]), $user);

        $this->assertSame(IncidentStatus::Resolved, $resolved->status);
        $this->assertSame('2026-12-25 12:00:00', $resolved->resolved_at?->toDateTimeString());
        $this->assertSame($member->id, $resolved->resolved_by_member_id);
        $this->assertSame('Cambio de junta y purga del circuito.', $resolved->resolution_notes);
        $this->assertSame(9200, $resolved->cost_minor);
        $this->assertSame('EUR', $resolved->currency);
        $this->assertNotNull($resolved->economic_transaction_id);
        $this->assertSame(1, EconomicTransaction::query()->where('household_id', $household->id)->count());
        $this->assertSame(9200, EconomicTransaction::query()->findOrFail($resolved->economic_transaction_id)->amount_minor);
        $history = IncidentStatusHistory::query()->where('incident_id', $incident->id)->orderBy('created_at')->orderBy('id')->get();
        $this->assertCount(3, $history);
        $latest = $history->last();
        $this->assertSame(IncidentStatus::Resolved, $latest->status);
        $this->assertSame(IncidentOperationalStatus::Working, $latest->operational_status);
        $this->assertSame($member->id, $latest->changed_by_member_id);

        try {
            app(ResolveIncident::class)->execute($resolved, ResolveIncidentData::fromArray([]), $user);
            $this->fail('Resolving twice should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('incident', $exception->errors());
        }

        try {
            app(DeleteIncident::class)->execute($resolved, $user);
            $this->fail('Resolved incidents cannot be deleted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('incident', $exception->errors());
        }
    }

    public function test_incident_corrective_task_links_unlink_and_delete_rules(): void
    {
        [$household, $user] = $this->makeTasksHousehold();
        $incident = app(CreateIncident::class)->execute($household, IncidentData::fromArray([
            'title' => 'Filtro de campana saturado',
        ]), $user);
        $task = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Limpiar filtro campana',
            'kind' => 'maintenance',
            'due_date' => '2026-12-26',
        ]), $user);

        app(LinkCorrectiveTask::class)->execute($incident, $task, $user);
        app(LinkCorrectiveTask::class)->execute($incident, $task, $user);
        $this->assertSame(1, $incident->tasks()->where('task_id', $task->id)->count());
        $this->assertSame($incident->id, $task->fresh()->incident_id);

        try {
            app(DeleteIncident::class)->execute($incident, $user);
            $this->fail('Incident with linked corrective tasks cannot be deleted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('incident', $exception->errors());
        }

        app(UnlinkCorrectiveTask::class)->execute($incident, $task, $user);
        $this->assertSame(0, $incident->tasks()->where('task_id', $task->id)->count());
        $this->assertNull($task->fresh()->incident_id);

        [$otherHousehold, $otherUser] = $this->makeTasksHousehold();
        $otherTask = app(CreateTask::class)->execute($otherHousehold, TaskData::fromArray(['title' => 'Ajena']), $otherUser);
        try {
            app(LinkCorrectiveTask::class)->execute($incident->fresh(), $otherTask, $user);
            $this->fail('Cross-household corrective linking should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('task', $exception->errors());
        }

        app(DeleteIncident::class)->execute($incident->fresh(), $user);
        $this->assertDatabaseMissing('incidents', ['id' => $incident->id]);
    }

    public function test_comments_thread_on_tasks_and_incidents(): void
    {
        [$household, $user, $member] = $this->makeTasksHousehold();
        $task = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Sacar la basura',
            'due_date' => '2026-12-26',
        ]), $user);
        $incident = app(CreateIncident::class)->execute($household, IncidentData::fromArray([
            'title' => 'Incidencia con hilo',
        ]), $user);

        $root = app(CreateTaskComment::class)->execute($household, $task, TaskCommentData::fromArray([
            'body' => '¿Alguien puede sacarla esta noche?',
        ]), $user);
        $reply = app(CreateTaskComment::class)->execute($household, $task, TaskCommentData::fromArray([
            'body' => 'Yo la saco.',
            'parent_id' => $root->id,
        ]), $user);

        $this->assertSame($task->id, $root->task_id);
        $this->assertNull($root->incident_id);
        $this->assertSame($member->id, $root->author_member_id);
        $this->assertSame($root->id, $reply->parent_id);

        $tree = app(TaskCommentQuery::class)->forTask($task);
        $this->assertCount(1, $tree);
        $this->assertSame('¿Alguien puede sacarla esta noche?', $tree[0]['body']);
        $this->assertCount(1, $tree[0]['replies']);
        $this->assertSame('Yo la saco.', $tree[0]['replies'][0]['body']);

        $incidentRoot = app(CreateTaskComment::class)->execute($household, $incident, TaskCommentData::fromArray([
            'body' => 'Comentario de incidencia',
        ]), $user);
        $this->assertSame($incident->id, $incidentRoot->incident_id);
        $incidentTree = app(TaskCommentQuery::class)->forIncident($incident);
        $this->assertCount(1, $incidentTree);
        $this->assertSame('Comentario de incidencia', $incidentTree[0]['body']);

        try {
            app(CreateTaskComment::class)->execute($household, $incident, TaskCommentData::fromArray([
                'body' => 'Respuesta cruzada',
                'parent_id' => $root->id,
            ]), $user);
            $this->fail('Reply parent from another target should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('parent_id', $exception->errors());
        }

        try {
            app(CreateTaskComment::class)->execute($household, $task, TaskCommentData::fromArray(['body' => '   ']), $user);
            $this->fail('Empty comment body should fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('body', $exception->errors());
        }
    }
}
