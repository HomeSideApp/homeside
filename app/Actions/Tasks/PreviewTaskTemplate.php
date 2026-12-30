<?php

namespace App\Actions\Tasks;

use App\Models\TaskTemplate;
use App\Models\TaskTemplateItem;
use App\Models\User;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Carbon;

/**
 * Builds the customized template preview payload without writing anything.
 */
final class PreviewTaskTemplate
{
    public function __construct(private readonly TasksGuard $guard) {}

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public function execute(TaskTemplate $template, array $overrides = [], ?User $actor = null): array
    {
        if ($actor !== null) {
            $this->guard->assertRead($actor, $template->household_id);
        }
        $template->loadMissing('items');

        $itemOverrides = $this->indexOverrides($overrides['items'] ?? []);
        $items = [];
        foreach ($template->items as $index => $item) {
            $override = $itemOverrides[$item->id] ?? $itemOverrides[$index] ?? [];
            $items[] = $this->buildItem($item, $index, $override, $overrides);
        }

        return [
            'template' => [
                'id' => $template->id,
                'household_id' => $template->household_id,
                'name' => $template->name,
                'description' => $template->description,
                'category' => $template->category?->value,
                'suggested_frequency' => $template->suggested_frequency,
                'recurrence_frequency' => $template->recurrence_frequency?->value,
                'recurrence_interval' => $template->recurrence_interval,
            ],
            'starts_at' => isset($overrides['starts_at'])
                ? Carbon::parse((string) $overrides['starts_at'])->toDateString()
                : Carbon::today()->toDateString(),
            'recurrence_frequency' => $overrides['recurrence_frequency'] ?? $template->recurrence_frequency?->value,
            'recurrence_interval' => $overrides['recurrence_interval'] ?? $template->recurrence_interval ?? 1,
            'items' => $items,
            'enabled_count' => count(array_filter($items, fn (array $item): bool => $item['enabled'])),
        ];
    }

    /**
     * @param  array<string, mixed>  $override
     * @param  array<string, mixed>  $global
     * @return array<string, mixed>
     */
    private function buildItem(TaskTemplateItem $item, int $index, array $override, array $global): array
    {
        return [
            'id' => $item->id,
            'position' => $item->position ?? $index,
            'enabled' => (bool) ($override['enabled'] ?? true),
            'kind' => $item->kind->value,
            'title' => isset($override['title']) ? (string) $override['title'] : $item->title,
            'description' => $override['description'] ?? $item->description,
            'category' => $override['category'] ?? $item->category?->value,
            'priority' => $override['priority'] ?? $item->priority?->value,
            'maintenance_type' => $override['maintenance_type'] ?? $item->maintenance_type?->value,
            'estimated_minutes' => $override['estimated_minutes'] ?? $item->estimated_minutes,
            'inventory_item_id' => $override['inventory_item_id'] ?? $global['inventory_item_id'] ?? $item->inventory_item_id,
            'location_id' => $override['location_id'] ?? $global['location_id'] ?? $item->location_id,
            'professional_contact_id' => $override['professional_contact_id'] ?? $global['professional_contact_id'] ?? $item->professional_contact_id,
            'assigned_member_id' => $override['assigned_member_id'] ?? $global['assigned_member_id'] ?? null,
            'steps' => $item->steps ?? [],
        ];
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    private function indexOverrides(mixed $items): array
    {
        $indexed = [];
        if (! is_array($items)) {
            return $indexed;
        }
        foreach ($items as $key => $override) {
            if (! is_array($override)) {
                continue;
            }
            if (isset($override['id']) && is_string($override['id'])) {
                $indexed[$override['id']] = $override;
            } else {
                $indexed[(string) $key] = $override;
            }
        }

        return $indexed;
    }
}
