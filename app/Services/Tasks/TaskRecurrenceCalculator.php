<?php

namespace App\Services\Tasks;

use App\Enums\RecurrenceFrequency;
use App\Enums\Tasks\TaskRecurrenceMode;
use App\Models\Task;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Calculates the next date of a recurring task for fixed-calendar and
 * after-completion modes. Weekdays use ISO-8601 values (1 = Monday, 7 = Sunday).
 */
final class TaskRecurrenceCalculator
{
    public function nextFixedDate(Task $task, CarbonInterface $after): ?Carbon
    {
        $frequency = $task->recurrence_frequency;
        if ($frequency === null) {
            return null;
        }

        $interval = max(1, (int) ($task->recurrence_interval ?? 1));
        $base = $this->baseDate($task, $after);
        $cursor = Carbon::instance($after)->startOfDay();

        $next = match ($frequency) {
            RecurrenceFrequency::Daily => $cursor->copy()->addDays($interval),
            RecurrenceFrequency::Weekly => $this->nextWeeklyFixed(
                $cursor,
                $base,
                $interval,
                is_array($task->recurrence_weekdays) ? $task->recurrence_weekdays : [],
            ),
            RecurrenceFrequency::Monthly => $cursor->copy()->addMonthsNoOverflow($interval),
            RecurrenceFrequency::Yearly => $cursor->copy()->addYearsNoOverflow($interval),
        };

        return $this->respectEnd($task, $next);
    }

    public function nextAfterCompletion(Task $task, CarbonInterface $completedAt): ?Carbon
    {
        $frequency = $task->recurrence_frequency;
        if ($frequency === null) {
            return null;
        }

        $interval = max(1, (int) ($task->recurrence_interval ?? 1));
        $base = Carbon::instance($completedAt)->startOfDay();

        $next = match ($frequency) {
            RecurrenceFrequency::Daily => $base->copy()->addDays($interval),
            RecurrenceFrequency::Weekly => $this->nextWeeklyAfterCompletion(
                $base,
                $interval,
                is_array($task->recurrence_weekdays) ? $task->recurrence_weekdays : [],
            ),
            RecurrenceFrequency::Monthly => $base->copy()->addMonthsNoOverflow($interval),
            RecurrenceFrequency::Yearly => $base->copy()->addYearsNoOverflow($interval),
        };

        return $this->respectEnd($task, $next);
    }

    public function nextDate(Task $task, CarbonInterface $after, ?CarbonInterface $completedAt = null): ?Carbon
    {
        if ($task->recurrence_frequency === null) {
            return null;
        }

        $mode = $task->recurrence_mode ?? TaskRecurrenceMode::FixedCalendar;
        if ($mode === TaskRecurrenceMode::AfterCompletion && $completedAt !== null) {
            return $this->nextAfterCompletion($task, $completedAt);
        }

        return $this->nextFixedDate($task, $after);
    }

    /**
     * @return list<Carbon>
     */
    public function previewForTask(Task $task, int $count = 4, ?CarbonInterface $from = null): array
    {
        if ($task->recurrence_frequency === null) {
            return [];
        }

        $mode = $task->recurrence_mode ?? TaskRecurrenceMode::FixedCalendar;
        if ($mode === TaskRecurrenceMode::AfterCompletion) {
            $base = $from !== null
                ? Carbon::instance($from)->startOfDay()
                : ($task->due_date ?? $task->recurrence_starts_at ?? Carbon::today())->copy()->startOfDay();
            $first = $this->nextAfterCompletion($task, $base->copy()->subDay());
            if ($first === null) {
                return [];
            }

            // For a preview the after-completion pattern is projected from the
            // reference date by repeating its interval.
            $dates = [];
            $cursor = $first->copy();
            $interval = max(1, (int) ($task->recurrence_interval ?? 1));
            for ($i = 0; $i < $count; $i++) {
                if ($task->recurrence_ends_at !== null && $cursor->gt($task->recurrence_ends_at->copy()->endOfDay())) {
                    break;
                }
                $dates[] = $cursor->copy();
                $cursor = match ($task->recurrence_frequency) {
                    RecurrenceFrequency::Daily => $cursor->copy()->addDays($interval),
                    RecurrenceFrequency::Weekly => $cursor->copy()->addWeeks($interval),
                    RecurrenceFrequency::Monthly => $cursor->copy()->addMonthsNoOverflow($interval),
                    RecurrenceFrequency::Yearly => $cursor->copy()->addYearsNoOverflow($interval),
                };
            }

            return $dates;
        }

        $cursor = $from !== null
            ? Carbon::instance($from)->startOfDay()->subDay()
            : $this->baseDate($task, $task->due_date ?? Carbon::today())->copy()->subDay();
        $dates = [];
        for ($i = 0; $i < $count; $i++) {
            $next = $this->nextFixedDate($task, $cursor);
            if ($next === null) {
                break;
            }
            $dates[] = $next;
            $cursor = $next;
        }

        return $dates;
    }

    /**
     * @param  array<int, int|string>  $weekdays
     */
    private function nextWeeklyFixed(Carbon $cursor, Carbon $base, int $interval, array $weekdays): Carbon
    {
        $days = $this->normalizeWeekdays($weekdays);
        if ($days === []) {
            return $cursor->copy()->addWeeks($interval);
        }

        $startWeek = $base->copy()->startOfWeek(Carbon::MONDAY);
        $candidate = $cursor->copy()->addDay()->startOfDay();
        for ($i = 0; $i < 1200; $i++) {
            if (in_array($candidate->dayOfWeekIso, $days, true) && $candidate->gte($base)) {
                $candidateWeek = $candidate->copy()->startOfWeek(Carbon::MONDAY);
                $weeks = (int) round($startWeek->diffInDays($candidateWeek, false) / 7);
                if ($weeks >= 0 && $weeks % $interval === 0) {
                    return $candidate->copy();
                }
            }
            $candidate->addDay();
        }

        return $cursor->copy()->addWeeks($interval);
    }

    /**
     * @param  array<int, int|string>  $weekdays
     */
    private function nextWeeklyAfterCompletion(Carbon $base, int $interval, array $weekdays): Carbon
    {
        $days = $this->normalizeWeekdays($weekdays);
        if ($days === []) {
            return $base->copy()->addWeeks($interval);
        }

        $candidate = $base->copy()->addDay()->startOfDay();
        for ($i = 0; $i < 400; $i++) {
            if (in_array($candidate->dayOfWeekIso, $days, true)) {
                return $interval <= 1
                    ? $candidate->copy()
                    : $candidate->copy()->addWeeks($interval - 1);
            }
            $candidate->addDay();
        }

        return $base->copy()->addWeeks($interval);
    }

    /**
     * @param  array<int, int|string>  $weekdays
     * @return list<int>
     */
    private function normalizeWeekdays(array $weekdays): array
    {
        $days = [];
        foreach ($weekdays as $day) {
            if (is_numeric($day)) {
                $value = (int) $day;
                if ($value === 0) {
                    $value = 7;
                }
                if ($value >= 1 && $value <= 7) {
                    $days[] = $value;
                }
            }
        }

        $days = array_values(array_unique($days));
        sort($days);

        return $days;
    }

    private function baseDate(Task $task, CarbonInterface $fallback): Carbon
    {
        $base = $task->recurrence_starts_at ?? $task->due_date;

        return $base !== null
            ? Carbon::instance($base)->startOfDay()
            : Carbon::instance($fallback)->startOfDay();
    }

    private function respectEnd(Task $task, Carbon $next): ?Carbon
    {
        if ($task->recurrence_ends_at !== null && $next->gt($task->recurrence_ends_at->copy()->endOfDay())) {
            return null;
        }

        return $next;
    }
}
