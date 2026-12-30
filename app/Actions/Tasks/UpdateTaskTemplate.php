<?php

namespace App\Actions\Tasks;

use App\Data\Tasks\TaskTemplateData;
use App\Models\Contact;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\TaskTemplate;
use App\Models\TaskTemplateItem;
use App\Models\User;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Updates a household template and replaces its item blueprints.
 */
final class UpdateTaskTemplate
{
    public function __construct(private readonly TasksGuard $guard) {}

    public function execute(TaskTemplate $template, TaskTemplateData $data, User $actor): TaskTemplate
    {
        $household = $this->guard->assertWrite($actor, $template->household_id);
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

        return DB::transaction(function () use ($template, $data): TaskTemplate {
            $template->update([
                'name' => $data->name,
                'description' => $data->description,
                'category' => $data->category,
                'suggested_frequency' => $data->suggestedFrequency,
                'recurrence_frequency' => $data->recurrenceFrequency,
                'recurrence_interval' => $data->recurrenceFrequency !== null ? max(1, (int) ($data->recurrenceInterval ?? 1)) : null,
            ]);
            $template->items()->delete();
            foreach ($data->items as $index => $item) {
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

            return $template->refresh()->load('items');
        });
    }
}
