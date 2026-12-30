<?php

namespace App\Console\Commands;

use App\Models\Household;
use App\Services\Tasks\TaskReminderDispatcher;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Sends due task reminder notifications for households with the tasks module enabled.
 */
final class NotifyDueTasks extends Command
{
    protected $signature = 'tasks:notify-due';

    protected $description = 'Dispatch due household task reminders (database and mail)';

    public function handle(TaskReminderDispatcher $dispatcher): int
    {
        $dispatched = 0;

        Household::query()
            ->whereHas('modules', fn (Builder $modules): Builder => $modules
                ->where('module', 'tasks')
                ->where('enabled', true))
            ->with('modules')
            ->orderBy('id')
            ->chunk(50, function ($households) use ($dispatcher, &$dispatched): void {
                foreach ($households as $household) {
                    $dispatched += $dispatcher->dispatchDueForHousehold($household);
                }
            });

        $this->info('Dispatched '.$dispatched.' task reminders.');

        return self::SUCCESS;
    }
}
