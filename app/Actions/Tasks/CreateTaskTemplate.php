<?php

namespace App\Actions\Tasks;

use App\Data\Tasks\TaskTemplateData;
use App\Data\Tasks\TaskTemplateItemData;
use App\Models\Contact;
use App\Models\Household;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\TaskTemplate;
use App\Models\TaskTemplateItem;
use App\Models\User;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates a household-scoped task template with ordered item blueprints.
 */
final class CreateTaskTemplate
{
    public function __construct(private readonly TasksGuard $guard) {}

    public function execute(Household|string $household, TaskTemplateData $data, User $actor): TaskTemplate
    {
        $householdModel = $this->guard->assertWrite($actor, $household);
        $this->validate($householdModel, $data, $actor);

        return DB::transaction(function () use ($householdModel, $data, $actor): TaskTemplate {
            $template = TaskTemplate::query()->create([
                'household_id' => $householdModel->id,
                'name' => $data->name,
                'description' => $data->description,
                'category' => $data->category,
                'suggested_frequency' => $data->suggestedFrequency,
                'recurrence_frequency' => $data->recurrenceFrequency,
                'recurrence_interval' => $data->recurrenceFrequency !== null ? max(1, (int) ($data->recurrenceInterval ?? 1)) : null,
                'created_by_member_id' => $this->guard->member($actor, $householdModel)?->id,
            ]);

            $this->writeItems($template, $data->items);

            return $template->refresh()->load('items');
        });
    }

    /** @param list<TaskTemplateItemData> $items */
    private function writeItems(TaskTemplate $template, array $items): void
    {
        foreach ($items as $index => $item) {
            if ($item->title === '') {
                throw ValidationException::withMessages(['items.'.$index.'.title' => 'The item title is required.']);
            }
            TaskTemplateItem::query()->create([
                'template_id' => $template->id,
                'position' => $item->position,
                'kind' => $item->kind,
                'title' => $item->title,
                'description' => $item->description,
                'category' => $item->category,
                'priority' => $item->priority,
                'maintenance_type' => $item->maintenanceType,
                'estimated_minutes' => $item->estimatedMinutes,
                'inventory_item_id' => $item->inventoryItemId,
                'location_id' => $item->locationId,
                'professional_contact_id' => $item->professionalContactId,
                'steps' => $item->steps === [] ? null : $item->steps,
            ]);
        }
    }

    private function validate(Household $household, TaskTemplateData $data, User $actor): void
    {
        if ($data->name === '') {
            throw ValidationException::withMessages(['name' => 'The template name is required.']);
        }
        foreach ($data->items as $index => $item) {
            if ($item->inventoryItemId !== null
                && ! InventoryItem::query()->where('household_id', $household->id)->whereKey($item->inventoryItemId)->exists()) {
                throw ValidationException::withMessages(['items.'.$index.'.inventory_item_id' => 'The inventory item does not belong to this household.']);
            }
            if ($item->locationId !== null
                && ! InventoryLocation::query()->where('household_id', $household->id)->whereKey($item->locationId)->exists()) {
                throw ValidationException::withMessages(['items.'.$index.'.location_id' => 'The location does not belong to this household.']);
            }
            if ($item->professionalContactId !== null
                && ! Contact::query()->visibleTo($actor)->whereKey($item->professionalContactId)->exists()) {
                throw ValidationException::withMessages(['items.'.$index.'.professional_contact_id' => 'The professional contact is not available.']);
            }
        }
    }
}
