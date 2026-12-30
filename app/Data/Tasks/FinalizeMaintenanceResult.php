<?php

namespace App\Data\Tasks;

use App\Models\EconomicTransaction;
use App\Models\Task;
use App\Models\TaskOccurrence;
use Carbon\CarbonInterface;

final readonly class FinalizeMaintenanceResult
{
    public function __construct(
        public TaskOccurrence $occurrence,
        public ?TaskOccurrence $nextOccurrence,
        public ?CarbonInterface $nextRecurrenceDate,
        public ?Task $followUpTask,
        public ?EconomicTransaction $transaction,
    ) {}
}
