<?php

namespace Tests\Feature\Tasks;

use App\Actions\Tasks\ArchiveRoutine;
use App\Actions\Tasks\CompleteRoutineStep;
use App\Actions\Tasks\CreateTask;
use App\Actions\Tasks\DuplicateRoutine;
use App\Actions\Tasks\FinishRoutine;
use App\Actions\Tasks\PauseRoutine;
use App\Actions\Tasks\ResumeRoutine;
use App\Actions\Tasks\StartRoutine;
use App\Data\Tasks\TaskData;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskState;
use App\Services\Tasks\TaskExecutionProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Tasks\Concerns\InteractsWithTasks;
use Tests\TestCase;

class RoutineExecutionTest extends TestCase
{
    use InteractsWithTasks, RefreshDatabase;

    public function test_routine_execution_tracks_per_member_progress_sequential_order_and_finish(): void
    {
        $this->travelTo(Carbon::parse('2026-12-25 10:00:00'));
        [$household, $user, $member] = $this->makeTasksHousehold();
        [, $secondMember] = $this->addTasksMember($household);

        $routine = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Limpieza semanal',
            'kind' => 'routine',
            'routine_mode' => 'scheduled',
            'due_date' => '2026-12-25',
            'execution_mode' => 'sequential',
            'checklist_steps' => [
                ['title' => 'Recoger encimera', 'assigned_member_id' => $member->id, 'estimated_minutes' => 15, 'is_required' => true, 'position' => 0],
                ['title' => 'Limpiar baño', 'assigned_member_id' => $secondMember->id, 'estimated_minutes' => 20, 'is_required' => true, 'position' => 1],
                ['title' => 'Pasar aspirador', 'assigned_member_id' => $member->id, 'estimated_minutes' => 15, 'is_required' => false, 'position' => 2],
            ],
        ]), $user);

        $occurrence = app(StartRoutine::class)->execute($routine, $user);
        $this->assertSame(TaskOccurrenceStatus::InProgress, $occurrence->status);
        $this->assertNotNull($occurrence->started_at);
        $this->assertSame(TaskState::InProgress, $routine->fresh()->state);
        $this->assertSame(3, $occurrence->occurrenceSteps()->count());

        $steps = $routine->checklistSteps()->get();
        $first = $steps[0];
        $second = $steps[1];
        $third = $steps[2];

        try {
            app(CompleteRoutineStep::class)->execute($routine->fresh(), $second->id, $user, $occurrence->id);
            $this->fail('Sequential routine must enforce step order.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('step', $exception->errors());
        }

        app(CompleteRoutineStep::class)->execute($routine->fresh(), $first->id, $user, $occurrence->id);
        $progress = app(TaskExecutionProgress::class)->forTask($routine->fresh(), $occurrence->fresh());
        $this->assertSame(3, $progress['total']);
        $this->assertSame(1, $progress['completed']);
        $this->assertSame(33, $progress['percent']);
        $this->assertCount(2, $progress['members']);
        $byMember = collect($progress['members'])->keyBy('member_id');
        $this->assertSame(1, $byMember[$member->id]['completed']);
        $this->assertSame(2, $byMember[$member->id]['total']);
        $this->assertSame(0, $byMember[$secondMember->id]['completed']);
        $this->assertSame(1, $byMember[$secondMember->id]['total']);

        try {
            app(FinishRoutine::class)->execute($routine->fresh(), $user, $occurrence->id);
            $this->fail('Required routine steps must be completed before finishing.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('steps', $exception->errors());
        }

        app(CompleteRoutineStep::class)->execute($routine->fresh(), $second->id, $user, $occurrence->id);
        app(CompleteRoutineStep::class)->execute($routine->fresh(), $third->id, $user, $occurrence->id);
        $finished = app(FinishRoutine::class)->execute($routine->fresh(), $user, $occurrence->id, Carbon::parse('2026-12-25 11:00:00'));
        $this->assertSame(TaskOccurrenceStatus::Completed, $finished->status);
        $progress = app(TaskExecutionProgress::class)->forTask($routine->fresh(), $finished);
        $this->assertSame(3, $progress['completed']);
        $this->assertSame(100, $progress['percent']);
    }

    public function test_routine_pause_resume_on_demand_duplicate_and_archive(): void
    {
        [$household, $user, $member] = $this->makeTasksHousehold();

        $routine = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Preparación de vacaciones',
            'kind' => 'routine',
            'routine_mode' => 'on_demand',
            'execution_mode' => 'independent',
            'checklist_steps' => [
                ['title' => 'Cerrar llave de paso', 'assigned_member_id' => $member->id, 'is_required' => false, 'position' => 0],
            ],
        ]), $user);

        $occurrence = app(StartRoutine::class)->execute($routine, $user);
        $this->assertSame(TaskOccurrenceStatus::InProgress, $occurrence->status);

        $paused = app(PauseRoutine::class)->execute($routine->fresh(), $user, $occurrence->id);
        $this->assertSame(TaskOccurrenceStatus::Paused, $paused->status);
        $this->assertSame(TaskState::Waiting, $routine->fresh()->state);

        $resumed = app(ResumeRoutine::class)->execute($routine->fresh(), $user, $occurrence->id);
        $this->assertSame(TaskOccurrenceStatus::InProgress, $resumed->status);

        $finished = app(FinishRoutine::class)->execute($routine->fresh(), $user, $occurrence->id);
        $this->assertSame(TaskOccurrenceStatus::Completed, $finished->status);
        $this->assertSame(TaskState::Pending, $routine->fresh()->state);
        $this->assertNull($routine->fresh()->completed_at);

        $duplicate = app(DuplicateRoutine::class)->execute($routine->fresh(), $user);
        $this->assertNotSame($routine->id, $duplicate->id);
        $this->assertSame(1, $duplicate->checklistSteps()->count());
        $this->assertSame(0, $duplicate->occurrences()->count());

        $archived = app(ArchiveRoutine::class)->execute($duplicate, $user);
        $this->assertSame(TaskState::Archived, $archived->state);
        $this->assertNotNull($archived->archived_at);
    }
}
