<?php

namespace App\Services\Tasks;

use App\Data\Tasks\TaskReminderData;
use App\Enums\HouseholdModule;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskState;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\TaskOccurrence;
use App\Models\TaskReminderDispatch;
use App\Models\TaskReminderRule;
use App\Models\User;
use App\Notifications\TaskReminderNotification;
use App\Support\HouseholdAccess;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

/**
 * Evaluates task reminder rules for a household and dispatches each
 * occurrence/rule/recipient alert exactly once.
 */
final class TaskReminderDispatcher
{
    public function dispatchDueForHousehold(Household $household, ?CarbonInterface $now = null): int
    {
        if (! $household->isModuleEnabled(HouseholdModule::Tasks)) {
            return 0;
        }

        $moment = $now !== null ? Carbon::instance($now) : Carbon::now();
        $access = app(HouseholdAccess::class);

        $rules = TaskReminderRule::query()
            ->where('is_active', true)
            ->whereHas('task', fn ($query) => $query
                ->where('household_id', $household->id)
                ->whereNotIn('state', [TaskState::Archived->value, TaskState::Cancelled->value]))
            ->with([
                'task',
                'recipients.member.user',
            ])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $dispatched = 0;
        foreach ($rules as $rule) {
            $task = $rule->task;
            $recipients = $this->recipients($household, $rule, $access);
            if ($recipients === []) {
                continue;
            }

            $occurrences = TaskOccurrence::query()
                ->where('task_id', $task->id)
                ->where('status', TaskOccurrenceStatus::Pending->value)
                ->orderBy('due_date')
                ->orderBy('due_time')
                ->orderBy('id')
                ->get();

            $targets = [];
            if ($rule->offset_minutes !== null) {
                foreach ($occurrences as $occurrence) {
                    $dueAt = $this->dueAt($occurrence);
                    $remindAt = $dueAt->copy()->subMinutes($rule->offset_minutes);
                    if ($remindAt->lte($moment)) {
                        $targets[] = $occurrence;
                    }
                }
            } elseif ($rule->remind_at !== null) {
                if ($rule->remind_at->lte($moment) && $occurrences->isNotEmpty()) {
                    $targets[] = $occurrences->first();
                }
            }

            foreach ($targets as $occurrence) {
                foreach ($recipients as $memberId => $user) {
                    $alertKey = 'task_reminder:'.$rule->id.':'.$occurrence->id.':'.$memberId;
                    if (TaskReminderDispatch::query()->where('alert_key', $alertKey)->exists()) {
                        continue;
                    }

                    try {
                        TaskReminderDispatch::query()->create([
                            'household_id' => $household->id,
                            'task_reminder_rule_id' => $rule->id,
                            'task_occurrence_id' => $occurrence->id,
                            'alert_key' => $alertKey,
                            'dispatched_at' => $moment,
                        ]);
                    } catch (UniqueConstraintViolationException) {
                        continue;
                    }

                    $dueDate = $occurrence->due_date->toDateString();
                    $dueLabel = $dueDate.($occurrence->due_time !== null ? ' '.substr($occurrence->due_time, 0, 5) : '');
                    $data = new TaskReminderData(
                        alertKey: $alertKey,
                        householdId: $household->id,
                        householdName: $household->name,
                        taskId: $task->id,
                        occurrenceId: $occurrence->id,
                        title: $task->title,
                        message: __('tasks.notifications.reminder.message', ['due' => $dueLabel]),
                        url: url('/households/'.$household->id.'/tasks/'.$task->id),
                        dueDate: $dueDate,
                        dueTime: $occurrence->due_time,
                        recipientMemberId: $memberId,
                    );
                    Notification::send($user, new TaskReminderNotification($data));
                    $dispatched++;
                }
            }
        }

        return $dispatched;
    }

    /**
     * @return array<string, User>
     */
    private function recipients(Household $household, TaskReminderRule $rule, HouseholdAccess $access): array
    {
        $members = [];
        if ($rule->recipients->isNotEmpty()) {
            foreach ($rule->recipients as $recipient) {
                $members[$recipient->member->id] = $recipient->member;
            }
        } else {
            $task = $rule->task;
            $assigned = $task->assignedMember;
            if ($assigned !== null) {
                $members[$assigned->id] = $assigned;
            } else {
                foreach (HouseholdMember::query()->where('household_id', $household->id)->with('user')->get() as $member) {
                    $members[$member->id] = $member;
                }
            }
        }

        $recipients = [];
        foreach ($members as $member) {
            $user = $member->user;
            if (! $user instanceof User) {
                continue;
            }
            if (! $access->allows($user, $household, 'tasks')) {
                continue;
            }
            $recipients[$member->id] = $user;
        }

        return $recipients;
    }

    private function dueAt(TaskOccurrence $occurrence): Carbon
    {
        return Carbon::parse(
            $occurrence->due_date->toDateString().' '.($occurrence->due_time ?? '00:00:00')
        );
    }
}
