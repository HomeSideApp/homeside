<?php

namespace Tests\Feature\Tasks;

use App\Actions\Tasks\CreateTask;
use App\Data\Tasks\TaskData;
use App\Enums\HouseholdAccessProfile;
use App\Models\TaskReminderDispatch;
use App\Notifications\TaskReminderNotification;
use App\Support\HouseholdAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Tasks\Concerns\InteractsWithTasks;
use Tests\TestCase;

class TaskRemindersTest extends TestCase
{
    use InteractsWithTasks, RefreshDatabase;

    public function test_notify_due_sends_database_and_mail_once_per_occurrence_rule_recipient(): void
    {
        Notification::fake();
        $this->travelTo(Carbon::parse('2026-12-26 08:00:00'));
        [$household, $user, $member] = $this->makeTasksHousehold();
        [$secondUser, $secondMember] = $this->addTasksMember($household);

        $task = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Sacar la basura',
            'due_date' => '2026-12-26',
            'due_time' => '09:00',
            'assigned_member_id' => $member->id,
            'reminder_rules' => [[
                'offset_minutes' => 60,
                'recipient_member_ids' => [$member->id, $secondMember->id],
            ]],
        ]), $user);

        $occurrence = $task->occurrences()->firstOrFail();
        $rule = $task->reminderRules()->firstOrFail();

        $this->artisan('tasks:notify-due')
            ->expectsOutput('Dispatched 2 task reminders.')
            ->assertSuccessful();

        Notification::assertSentTimes(TaskReminderNotification::class, 2);
        Notification::assertSentTo($user, TaskReminderNotification::class, function (TaskReminderNotification $notification, array $channels) use ($user, $task, $occurrence, $rule, $member, $household): bool {
            $payload = $notification->data->payload();
            $mail = $notification->toMail($user);

            return $channels === ['database', 'mail']
                && $notification->via($user) === ['database', 'mail']
                && $payload['type'] === 'task_reminder'
                && $payload['task_id'] === $task->id
                && $payload['occurrence_id'] === $occurrence->id
                && $payload['title'] === 'Sacar la basura'
                && str_contains($payload['alert_key'], $rule->id)
                && str_contains($payload['alert_key'], $occurrence->id)
                && str_contains($payload['alert_key'], $member->id)
                && str_contains($payload['url'], '/households/'.$household->id.'/tasks/'.$task->id)
                && $mail instanceof MailMessage
                && is_string($mail->subject) && $mail->subject !== ''
                && $mail->actionUrl === $payload['url'];
        });
        Notification::assertSentTo($secondUser, TaskReminderNotification::class);

        $this->assertSame(2, TaskReminderDispatch::query()->where('household_id', $household->id)->count());
        $this->assertDatabaseHas('task_reminder_dispatches', [
            'task_reminder_rule_id' => $rule->id,
            'task_occurrence_id' => $occurrence->id,
            'alert_key' => 'task_reminder:'.$rule->id.':'.$occurrence->id.':'.$member->id,
        ]);

        $this->artisan('tasks:notify-due')
            ->expectsOutput('Dispatched 0 task reminders.')
            ->assertSuccessful();
        Notification::assertSentTimes(TaskReminderNotification::class, 2);
        $this->assertSame(2, TaskReminderDispatch::query()->where('household_id', $household->id)->count());
    }

    public function test_reminders_respect_timing_module_enabled_access_exact_datetime_and_assignee_fallback(): void
    {
        Notification::fake();
        $this->travelTo(Carbon::parse('2026-12-26 07:30:00'));
        [$household, $user, $member] = $this->makeTasksHousehold();
        [$blockedUser, $blockedMember] = $this->addTasksMember($household, HouseholdAccessProfile::Member, ['tasks' => 'none']);
        $access = app(HouseholdAccess::class);
        $access->forget($blockedUser->id);

        $relative = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Regar plantas',
            'due_date' => '2026-12-26',
            'due_time' => '09:00',
            'assigned_member_id' => $member->id,
            'reminder_rules' => [[
                'offset_minutes' => 60,
                'recipient_member_ids' => [$member->id, $blockedMember->id],
            ]],
        ]), $user);

        $this->artisan('tasks:notify-due')
            ->expectsOutput('Dispatched 0 task reminders.')
            ->assertSuccessful();
        Notification::assertNothingSent();

        $exact = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Llamar al fontanero',
            'due_date' => '2026-12-26',
            'due_time' => '10:00',
            'assigned_member_id' => $blockedMember->id,
            'reminder_rules' => [[
                'remind_at' => '2026-12-26 07:30:00',
                'recipient_member_ids' => [$blockedMember->id, $member->id],
            ]],
        ]), $user);

        $this->artisan('tasks:notify-due')
            ->expectsOutput('Dispatched 1 task reminders.')
            ->assertSuccessful();
        Notification::assertSentTimes(TaskReminderNotification::class, 1);
        Notification::assertSentTo($user, TaskReminderNotification::class);
        Notification::assertNotSentTo($blockedUser, TaskReminderNotification::class);

        $fallback = app(CreateTask::class)->execute($household, TaskData::fromArray([
            'title' => 'Tarea sin destinatarios',
            'due_date' => '2026-12-26',
            'due_time' => '09:00',
            'assigned_member_id' => $member->id,
            'reminder_rules' => [[
                'offset_minutes' => 60,
                'recipient_member_ids' => [],
            ]],
        ]), $user);

        $this->artisan('tasks:notify-due')
            ->expectsOutput('Dispatched 0 task reminders.')
            ->assertSuccessful();
        Notification::assertSentTimes(TaskReminderNotification::class, 1);

        $this->travelTo(Carbon::parse('2026-12-26 08:00:00'));
        $this->artisan('tasks:notify-due')
            ->expectsOutput('Dispatched 2 task reminders.')
            ->assertSuccessful();
        Notification::assertSentTimes(TaskReminderNotification::class, 3);
        $this->assertSame(1, TaskReminderDispatch::query()->where('task_occurrence_id', $relative->occurrences()->firstOrFail()->id)->count());
        $this->assertSame(1, TaskReminderDispatch::query()->where('task_occurrence_id', $fallback->occurrences()->firstOrFail()->id)->count());
        $this->assertSame(1, TaskReminderDispatch::query()->where('task_occurrence_id', $exact->occurrences()->firstOrFail()->id)->count());

        [$disabledHousehold, $disabledUser, $disabledMember] = $this->makeTasksHousehold();
        app(CreateTask::class)->execute($disabledHousehold, TaskData::fromArray([
            'title' => 'Casa deshabilitada',
            'due_date' => '2026-12-26',
            'due_time' => '09:00',
            'assigned_member_id' => $disabledMember->id,
            'reminder_rules' => [[
                'offset_minutes' => 60,
                'recipient_member_ids' => [$disabledMember->id],
            ]],
        ]), $disabledUser);
        $disabledHousehold->modules()->where('module', 'tasks')->update(['enabled' => false]);
        app(HouseholdAccess::class)->forget($disabledUser->id);

        $this->artisan('tasks:notify-due')
            ->expectsOutput('Dispatched 0 task reminders.')
            ->assertSuccessful();
        Notification::assertNotSentTo($disabledUser, TaskReminderNotification::class);
        $this->assertSame(0, TaskReminderDispatch::query()->where('household_id', $disabledHousehold->id)->count());
    }
}
