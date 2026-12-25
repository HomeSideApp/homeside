<?php

namespace App\Services\Inventory;

use App\Data\Inventory\InventoryAlertData;
use App\Models\Household;
use App\Models\InventoryAlertDispatch;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\InventoryMaintenanceTask;
use App\Models\InventoryRestockRule;
use App\Models\InventoryWarranty;
use App\Notifications\Inventory\InventoryAlertNotification;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

/**
 * Evaluates due inventory alerts for a household and dispatches them with dedupe markers.
 */
final class InventoryAlertDispatcher
{
    public function __construct(private readonly InventoryAlertRecipients $recipients) {}

    /**
     * Evaluate and dispatch every due alert for a household.
     */
    public function dispatchDueForHousehold(Household $household, ?CarbonInterface $now = null): int
    {
        $moment = $now !== null ? Carbon::instance($now) : Carbon::now();
        $dispatched = 0;

        foreach ($this->warrantyAlerts($household, $moment) as $alert) {
            if ($this->dispatchAlert($household, $alert)) {
                $dispatched++;
            }
        }

        foreach ($this->maintenanceAlerts($household, $moment) as $entry) {
            if ($this->dispatchAlert($household, $entry['data'], $entry['responsible_member_id'])) {
                $dispatched++;
            }
        }

        foreach ($this->loanAlerts($household, $moment) as $alert) {
            if ($this->dispatchAlert($household, $alert)) {
                $dispatched++;
            }
        }

        $rules = InventoryRestockRule::query()
            ->forHousehold($household->id)
            ->alertsEnabled()
            ->with(['item.units'])
            ->get();
        foreach ($rules as $rule) {
            $item = $rule->item;
            if (! $item->isActive()) {
                continue;
            }
            $stock = $item->totalStock();
            if (! $rule->triggersLowStock($stock)) {
                continue;
            }
            if ($this->dispatchLowStock($item, $stock, $moment)) {
                $dispatched++;
            }
        }

        return $dispatched;
    }

    /**
     * Dispatch the immediate low-stock alert for an item (deduped per day).
     */
    public function dispatchLowStock(InventoryItem $item, float $stock, ?CarbonInterface $now = null): bool
    {
        $household = Household::query()->find($item->household_id);
        if ($household === null || ! $item->isActive()) {
            return false;
        }
        $rule = $item->relationLoaded('restockRule') ? $item->restockRule : $item->restockRule()->first();
        if ($rule === null || ! $rule->alerts_enabled) {
            return false;
        }

        $moment = $now !== null ? Carbon::instance($now) : Carbon::now();
        $key = 'low_stock:'.$item->id.':'.$moment->toDateString();
        if ($this->alreadyDispatched($key)) {
            return false;
        }

        $replacements = [
            'item' => $item->name,
            'stock' => $this->formatNumber($stock),
            'unit' => __('inventory.units.'.$item->unit->value),
        ];
        $data = new InventoryAlertData(
            type: 'low_stock',
            alertKey: $key,
            householdId: $household->id,
            householdName: $household->name,
            title: __('inventory.notifications.low_stock.title', $replacements),
            message: __('inventory.notifications.low_stock.line', $replacements),
            url: route('households.inventory.items.show', ['household' => $household, 'item' => $item]),
            replacements: $replacements,
            itemId: $item->id,
        );

        return $this->dispatchAlert($household, $data);
    }

    /**
     * @return list<InventoryAlertData>
     */
    private function warrantyAlerts(Household $household, Carbon $now): array
    {
        $today = $now->copy()->startOfDay();
        $warranties = InventoryWarranty::query()
            ->forHousehold($household->id)
            ->active()
            ->whereNotNull('expires_at')
            ->whereHas('item', fn (Builder $items): Builder => $items->active())
            ->with('item')
            ->get();

        $alerts = [];
        foreach ($warranties as $warranty) {
            $item = $warranty->item;
            if ($warranty->expires_at === null) {
                continue;
            }
            $expires = $warranty->expires_at->copy()->startOfDay();
            $date = $expires->toDateString();
            if ($expires->lt($today)) {
                $suffix = 'expired';
            } elseif ($expires->lte($today->copy()->addDays((int) $warranty->reminder_days_before))) {
                $suffix = 'upcoming';
            } else {
                continue;
            }
            $type = 'warranty_'.$suffix;
            $key = 'warranty:'.$warranty->id.':'.$date.':'.$suffix;
            if ($this->alreadyDispatched($key)) {
                continue;
            }
            $replacements = [
                'warranty' => $warranty->name,
                'item' => $item->name,
                'date' => $date,
            ];
            $alerts[] = new InventoryAlertData(
                type: $type,
                alertKey: $key,
                householdId: $household->id,
                householdName: $household->name,
                title: __('inventory.notifications.'.$type.'.title', $replacements),
                message: __('inventory.notifications.'.$type.'.line', $replacements),
                url: route('households.inventory.items.show', ['household' => $household, 'item' => $item]),
                replacements: $replacements,
                itemId: $item->id,
                warrantyId: $warranty->id,
            );
        }

        return $alerts;
    }

    /**
     * @return list<array{data: InventoryAlertData, responsible_member_id: string|null}>
     */
    private function maintenanceAlerts(Household $household, Carbon $now): array
    {
        $today = $now->copy()->startOfDay();
        $tasks = InventoryMaintenanceTask::query()
            ->forHousehold($household->id)
            ->active()
            ->whereNotNull('next_due_at')
            ->whereHas('item', fn (Builder $items): Builder => $items->active())
            ->with('item')
            ->get();

        $alerts = [];
        foreach ($tasks as $task) {
            $item = $task->item;
            if ($task->next_due_at === null) {
                continue;
            }
            $due = $task->next_due_at->copy()->startOfDay();
            $date = $due->toDateString();
            if ($due->lt($today)) {
                $suffix = 'overdue';
            } elseif ($due->lte($today->copy()->addDays((int) $task->reminder_days_before))) {
                $suffix = 'due';
            } else {
                continue;
            }
            $type = 'maintenance_'.$suffix;
            $key = 'maintenance:'.$task->id.':'.$date.':'.$suffix;
            if ($this->alreadyDispatched($key)) {
                continue;
            }
            $replacements = [
                'task' => $task->name,
                'item' => $item->name,
                'date' => $date,
            ];
            $alerts[] = [
                'data' => new InventoryAlertData(
                    type: $type,
                    alertKey: $key,
                    householdId: $household->id,
                    householdName: $household->name,
                    title: __('inventory.notifications.'.$type.'.title', $replacements),
                    message: __('inventory.notifications.'.$type.'.line', $replacements),
                    url: route('households.inventory.items.show', ['household' => $household, 'item' => $item]),
                    replacements: $replacements,
                    itemId: $item->id,
                    taskId: $task->id,
                ),
                'responsible_member_id' => $task->responsible_member_id,
            ];
        }

        return $alerts;
    }

    /**
     * @return list<InventoryAlertData>
     */
    private function loanAlerts(Household $household, Carbon $now): array
    {
        $loans = InventoryLoan::query()
            ->forHousehold($household->id)
            ->active()
            ->whereNotNull('expected_return_at')
            ->whereDate('expected_return_at', '<', $now->toDateString())
            ->with(['item', 'contact'])
            ->get();

        $alerts = [];
        foreach ($loans as $loan) {
            $item = $loan->item;
            if ($loan->expected_return_at === null) {
                continue;
            }
            $date = $loan->expected_return_at->toDateString();
            $key = 'loan:'.$loan->id.':overdue:'.$date;
            if ($this->alreadyDispatched($key)) {
                continue;
            }
            $borrower = $loan->borrower_name;
            if ($borrower === '') {
                $contact = $loan->relationLoaded('contact') ? $loan->getRelation('contact') : null;
                $borrower = is_object($contact) && isset($contact->display_name) ? (string) $contact->display_name : '';
            }
            $replacements = [
                'item' => $item->name,
                'borrower' => $borrower,
                'date' => $date,
            ];
            $alerts[] = new InventoryAlertData(
                type: 'loan_overdue',
                alertKey: $key,
                householdId: $household->id,
                householdName: $household->name,
                title: __('inventory.notifications.loan_overdue.title', $replacements),
                message: __('inventory.notifications.loan_overdue.line', $replacements),
                url: route('households.inventory.items.show', ['household' => $household, 'item' => $item]),
                replacements: $replacements,
                itemId: $item->id,
                loanId: $loan->id,
            );
        }

        return $alerts;
    }

    private function dispatchAlert(Household $household, InventoryAlertData $data, ?string $preferredMemberId = null): bool
    {
        if ($this->alreadyDispatched($data->alertKey)) {
            return false;
        }

        $recipients = $this->recipients->forHousehold($household, $preferredMemberId);
        if ($recipients->isEmpty()) {
            return false;
        }

        Notification::send($recipients, new InventoryAlertNotification($data));
        InventoryAlertDispatch::query()->create([
            'household_id' => $household->id,
            'alert_key' => $data->alertKey,
            'dispatched_at' => now(),
        ]);

        return true;
    }

    private function alreadyDispatched(string $alertKey): bool
    {
        return InventoryAlertDispatch::query()->where('alert_key', $alertKey)->exists();
    }

    private function formatNumber(float $value): string
    {
        $formatted = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }
}
