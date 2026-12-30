<?php

namespace App\Actions\Tasks;

use App\Actions\Inventory\ConsumeInventoryStock;
use App\Actions\Inventory\ResolveInventoryEconomyLink;
use App\Data\Tasks\FinalizeMaintenanceData;
use App\Data\Tasks\FinalizeMaintenanceResult;
use App\Enums\Tasks\TaskKind;
use App\Enums\Tasks\TaskOccurrenceStatus;
use App\Enums\Tasks\TaskState;
use App\Models\EconomicTransaction;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\Task;
use App\Models\TaskMaterial;
use App\Models\TaskOccurrence;
use App\Models\TaskOccurrenceMaterial;
use App\Models\User;
use App\Services\Tasks\TaskCloner;
use App\Services\Tasks\TaskNestedStateWriter;
use App\Services\Tasks\TaskOccurrenceManager;
use App\Services\Tasks\TaskRotationManager;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Finalizes a maintenance intervention atomically: execution result, stock
 * discounting of consumables, economy link, documents, next recurrence and
 * optional follow-up task. Repeated confirmation is idempotent.
 */
final class FinalizeMaintenance
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly TaskOccurrenceManager $occurrences,
        private readonly TaskRotationManager $rotations,
        private readonly TaskNestedStateWriter $nested,
        private readonly ResolveInventoryEconomyLink $economyLinks,
        private readonly ConsumeInventoryStock $consumeStock,
        private readonly TaskCloner $cloner,
    ) {}

    public function execute(Task $task, FinalizeMaintenanceData $data, User $actor): FinalizeMaintenanceResult
    {
        $household = $this->guard->assertWrite($actor, $task->household_id);
        $this->guard->assertHouseholdMember($household, $data->completedByMemberId, 'completed_by_member_id');
        $this->guard->assertHouseholdMember($household, $data->paidByMemberId, 'paid_by_member_id');

        return DB::transaction(function () use ($task, $data, $actor, $household): FinalizeMaintenanceResult {
            $task->refresh();

            if ($task->measurement_mandatory && ($data->measurements === null || $data->measurements === [])) {
                throw ValidationException::withMessages([
                    'measurements' => 'A measurement is required to finalize this intervention.',
                ]);
            }

            $occurrence = $this->resolveOccurrence($task, $data);
            $locked = TaskOccurrence::query()->whereKey($occurrence->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === TaskOccurrenceStatus::Completed) {
                return $this->idempotentResult($task->refresh(), $locked);
            }

            $member = $this->guard->member($actor, $household);
            $moment = $data->completedAt;

            $realCostMinor = $data->realCostMinor;
            $currency = $data->currency ?? $task->currency;
            if ($data->economyLink !== null) {
                $expense = $data->economyLink->newExpense;
                if ($expense !== null) {
                    if ($realCostMinor !== null && $realCostMinor !== $expense->amountMinor) {
                        throw ValidationException::withMessages([
                            'new_expense.amount' => 'The new expense amount must match the real cost.',
                        ]);
                    }
                    $realCostMinor = $expense->amountMinor;
                    $currency = $currency ?? $expense->currency;
                }
            }

            $transactionId = $data->economyLink !== null
                ? $this->economyLinks->execute(
                    $household,
                    $actor,
                    $data->economyLink->toInventoryLink(),
                    $realCostMinor,
                    $currency,
                    $task->title,
                    $moment,
                )
                : null;

            $transaction = $transactionId !== null
                ? EconomicTransaction::query()->find($transactionId)
                : null;
            if ($transaction !== null) {
                $realCostMinor ??= $transaction->amount_minor;
                $currency ??= $transaction->currency;
                if ($data->economyLink->newExpense !== null) {
                    $realCostMinor = $transaction->amount_minor;
                    $currency = $transaction->currency;
                }
            }

            $this->finalizeMaterials($task, $locked, $data, $actor, $household, $currency);

            if ($data->documents !== []) {
                $this->nested->writeDocuments($task, $data->documents, $actor, false, $locked->id);
            }

            $locked->update([
                'status' => TaskOccurrenceStatus::Completed,
                'completed_at' => $moment,
                'completed_by_member_id' => $data->completedByMemberId ?? $member?->id,
                'paused_at' => null,
                'real_duration_minutes' => $data->realDurationMinutes,
                'result' => $data->result,
                'final_equipment_status' => $data->finalEquipmentStatus,
                'measurements' => $data->measurements,
                'notes' => $data->notes,
                'real_cost_minor' => $realCostMinor,
                'currency' => $currency,
                'paid_by_member_id' => $data->paidByMemberId,
                'economic_transaction_id' => $transactionId ?? $locked->economic_transaction_id,
            ]);

            $taskUpdates = [
                'paused_at' => null,
            ];
            if ($transactionId !== null) {
                $taskUpdates['economic_transaction_id'] = $transactionId;
            }
            $task->update($taskUpdates);
            $task->refresh();

            $this->rotations->advance($task->refresh());

            $nextOccurrence = null;
            if ($task->recurrence_frequency !== null) {
                $nextOccurrence = $this->occurrences->advanceAfterCompletion($task->refresh(), $locked->refresh());
            }

            if ($nextOccurrence !== null) {
                $task->update([
                    'state' => TaskState::Pending,
                    'completed_at' => null,
                    'paused_at' => null,
                ]);
            } else {
                $task->update([
                    'state' => TaskState::Completed,
                    'completed_at' => $moment,
                    'paused_at' => null,
                    'recurrence_next_at' => null,
                ]);
            }

            $followUp = null;
            if ($data->createFollowUp) {
                $followUp = $this->cloner->clone($task->refresh(), $actor, [
                    'title' => $data->followUpTitle !== null && trim($data->followUpTitle) !== ''
                        ? trim($data->followUpTitle)
                        : $task->title,
                    'kind' => TaskKind::Task,
                    'state' => TaskState::Pending,
                    'due_date' => ($data->followUpDueDate ?? $moment->copy()->startOfDay())->toDateString(),
                    'due_time' => $task->due_time,
                    'recurrence_mode' => null,
                    'recurrence_frequency' => null,
                    'recurrence_interval' => null,
                    'recurrence_starts_at' => null,
                    'recurrence_weekdays' => null,
                    'recurrence_ends_at' => null,
                    'recurrence_next_at' => null,
                    'completed_at' => null,
                    'archived_at' => null,
                    'paused_at' => null,
                    'economic_transaction_id' => null,
                    'copy_rotation' => false,
                    'copy_reminder_rules' => false,
                ]);
            }

            return new FinalizeMaintenanceResult(
                occurrence: $locked->refresh()->load(['task', 'materials', 'photos']),
                nextOccurrence: $nextOccurrence,
                nextRecurrenceDate: $nextOccurrence?->due_date?->copy(),
                followUpTask: $followUp,
                transaction: $transaction,
            );
        });
    }

    private function resolveOccurrence(Task $task, FinalizeMaintenanceData $data): TaskOccurrence
    {
        if ($data->occurrenceId !== null) {
            $occurrence = TaskOccurrence::query()
                ->where('task_id', $task->id)
                ->whereKey($data->occurrenceId)
                ->first();
            if ($occurrence === null) {
                throw ValidationException::withMessages(['occurrence' => 'The occurrence does not belong to this task.']);
            }

            return $occurrence;
        }

        $occurrence = TaskOccurrence::query()
            ->where('task_id', $task->id)
            ->whereIn('status', [
                TaskOccurrenceStatus::Pending->value,
                TaskOccurrenceStatus::InProgress->value,
                TaskOccurrenceStatus::Paused->value,
            ])
            ->orderBy('due_date')
            ->first();
        if ($occurrence !== null) {
            return $occurrence;
        }

        return $this->occurrences->ensureOccurrenceForDate(
            $task,
            $data->completedAt->copy()->startOfDay(),
            $task->due_time,
        );
    }

    private function finalizeMaterials(
        Task $task,
        TaskOccurrence $occurrence,
        FinalizeMaintenanceData $data,
        User $actor,
        Household $household,
        ?string $currency,
    ): void {
        foreach ($data->materials as $index => $material) {
            $taskMaterial = null;
            if ($material->taskMaterialId !== null) {
                $taskMaterial = TaskMaterial::query()
                    ->where('task_id', $task->id)
                    ->whereKey($material->taskMaterialId)
                    ->first();
                if ($taskMaterial === null) {
                    throw ValidationException::withMessages([
                        'materials.'.$index.'.task_material_id' => 'The material does not belong to this task.',
                    ]);
                }
            }

            if ($material->quantity <= 0) {
                continue;
            }

            $row = null;
            if ($material->occurrenceMaterialId !== null) {
                $row = TaskOccurrenceMaterial::query()
                    ->where('occurrence_id', $occurrence->id)
                    ->whereKey($material->occurrenceMaterialId)
                    ->first();
            }
            if ($row === null && $taskMaterial !== null) {
                $row = TaskOccurrenceMaterial::query()
                    ->where('occurrence_id', $occurrence->id)
                    ->where('task_material_id', $taskMaterial->id)
                    ->first();
            }
            if ($row === null) {
                $row = TaskOccurrenceMaterial::query()
                    ->where('occurrence_id', $occurrence->id)
                    ->when($material->inventoryItemId !== null, fn ($q) => $q->where('inventory_item_id', $material->inventoryItemId))
                    ->when($material->inventoryItemId === null, fn ($q) => $q->where('name', $material->name ?? ''))
                    ->first();
            }

            $inventoryItemId = $material->inventoryItemId ?? $taskMaterial?->inventory_item_id;
            $inventoryItem = null;
            if ($inventoryItemId !== null) {
                $inventoryItem = InventoryItem::query()
                    ->where('household_id', $household->id)
                    ->whereKey($inventoryItemId)
                    ->first();
                if ($inventoryItem === null) {
                    throw ValidationException::withMessages([
                        'materials.'.$index.'.inventory_item_id' => 'The inventory item does not belong to this household.',
                    ]);
                }
            }

            $name = $material->name;
            if ($name === null && $taskMaterial !== null) {
                $name = $taskMaterial->name;
            }
            if ($name === null && $inventoryItem !== null) {
                $name = $inventoryItem->name;
            }
            if ($name === null || trim($name) === '') {
                throw ValidationException::withMessages([
                    'materials.'.$index.'.name' => 'The consumed material name is required.',
                ]);
            }

            $unit = $material->unit;
            if ($unit === null && $taskMaterial !== null) {
                $unit = $taskMaterial->unit;
            }
            if ($unit === null && $inventoryItem !== null) {
                $unit = $inventoryItem->unit->value;
            }
            $costMinor = $material->costMinor ?? ($taskMaterial !== null ? $taskMaterial->cost_minor : null);
            $materialCurrency = $material->currency;
            if ($materialCurrency === null && $taskMaterial !== null) {
                $materialCurrency = $taskMaterial->currency;
            }
            if ($materialCurrency === null && $inventoryItem !== null) {
                $materialCurrency = $inventoryItem->currency;
            }
            $materialCurrency ??= $currency;

            $attributes = [
                'occurrence_id' => $occurrence->id,
                'task_material_id' => $taskMaterial !== null ? $taskMaterial->id : ($row !== null ? $row->task_material_id : null),
                'inventory_item_id' => $inventoryItemId,
                'name' => trim($name),
                'quantity' => $material->quantity,
                'unit' => $unit,
                'cost_minor' => $costMinor,
                'currency' => $materialCurrency,
            ];

            if ($row === null) {
                $row = TaskOccurrenceMaterial::query()->create($attributes);
            } else {
                $row->update($attributes);
            }

            if ($inventoryItem !== null && $row->stock_discounted_at === null) {
                $this->consumeStock->execute(
                    $inventoryItem,
                    (float) $row->quantity,
                    $actor,
                    'task_occurrence',
                    [
                        'task_id' => $task->id,
                        'occurrence_id' => $occurrence->id,
                        'occurrence_material_id' => $row->id,
                    ],
                );
                $row->update(['stock_discounted_at' => Carbon::now()]);
            }
        }
    }

    private function idempotentResult(Task $task, TaskOccurrence $occurrence): FinalizeMaintenanceResult
    {
        $next = TaskOccurrence::query()
            ->where('task_id', $task->id)
            ->where('status', TaskOccurrenceStatus::Pending->value)
            ->orderBy('due_date')
            ->first();
        $transaction = $occurrence->economic_transaction_id !== null
            ? EconomicTransaction::query()->find($occurrence->economic_transaction_id)
            : null;

        return new FinalizeMaintenanceResult(
            occurrence: $occurrence->refresh()->load(['task', 'materials', 'photos']),
            nextOccurrence: $next,
            nextRecurrenceDate: $next?->due_date?->copy(),
            followUpTask: null,
            transaction: $transaction,
        );
    }
}
