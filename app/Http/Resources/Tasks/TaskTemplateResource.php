<?php

namespace App\Http\Resources\Tasks;

use App\Http\Resources\Tasks\Concerns\BuildsTaskUrls;
use App\Models\TaskTemplate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TaskTemplate */
final class TaskTemplateResource extends JsonResource
{
    use BuildsTaskUrls;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $template = $this->resource;
        $items = $template->relationLoaded('items') ? $template->items : collect();

        return [
            'id' => $template->id,
            'household_id' => $template->household_id,
            'name' => $template->name,
            'description' => $template->description,
            'category' => $template->category?->value,
            'suggested_frequency' => $template->suggested_frequency,
            'recurrence_frequency' => $template->recurrence_frequency?->value,
            'recurrence_interval' => $template->recurrence_interval,
            'created_by_member_id' => $template->created_by_member_id,
            'items_count' => $items->count(),
            'items' => $items->map(fn ($item): array => [
                'id' => $item->id,
                'template_id' => $item->template_id,
                'position' => $item->position,
                'kind' => $item->kind->value,
                'title' => $item->title,
                'description' => $item->description,
                'category' => $item->category?->value,
                'priority' => $item->priority?->value,
                'maintenance_type' => $item->maintenance_type?->value,
                'estimated_minutes' => $item->estimated_minutes,
                'inventory_item_id' => $item->inventory_item_id,
                'inventory_item_name' => $item->inventoryItem?->name,
                'location_id' => $item->location_id,
                'location_name' => $item->location?->name,
                'professional_contact_id' => $item->professional_contact_id,
                'professional_contact_name' => $item->professionalContact?->display_name,
                'steps' => $item->steps ?? [],
                'links' => [
                    'preview' => $this->taskUrl($request, 'households.tasks.templates.preview', [
                        'household' => $template->household_id,
                        'template' => $template->id,
                    ], 'households/'.$template->household_id.'/tasks/templates/'.$template->id.'/preview'),
                    'use' => $this->taskUrl($request, 'households.tasks.templates.use', [
                        'household' => $template->household_id,
                        'template' => $template->id,
                    ], 'households/'.$template->household_id.'/tasks/templates/'.$template->id.'/use'),
                ],
            ])->values()->all(),
            'links' => [
                'self' => $this->taskUrl($request, 'households.tasks.templates.show', [
                    'household' => $template->household_id,
                    'template' => $template->id,
                ], 'households/'.$template->household_id.'/tasks/templates/'.$template->id),
                'edit' => $this->taskUrl($request, 'households.tasks.templates.edit', [
                    'household' => $template->household_id,
                    'template' => $template->id,
                ], 'households/'.$template->household_id.'/tasks/templates/'.$template->id.'/edit'),
                'preview' => $this->taskUrl($request, 'households.tasks.templates.preview', [
                    'household' => $template->household_id,
                    'template' => $template->id,
                ], 'households/'.$template->household_id.'/tasks/templates/'.$template->id.'/preview'),
                'use' => $this->taskUrl($request, 'households.tasks.templates.use', [
                    'household' => $template->household_id,
                    'template' => $template->id,
                ], 'households/'.$template->household_id.'/tasks/templates/'.$template->id.'/use'),
            ],
            'created_at' => $template->created_at?->toISOString(),
            'updated_at' => $template->updated_at?->toISOString(),
        ];
    }
}
