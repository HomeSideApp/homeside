<?php

namespace App\Actions\Tasks;

use App\Data\Tasks\TaskData;
use App\Models\Task;
use App\Models\TaskTemplate;
use App\Models\User;
use App\Services\Tasks\TasksGuard;
use Illuminate\Support\Facades\DB;

/**
 * Creates household tasks from a template's enabled items, applying overrides.
 */
final class CreateTasksFromTemplate
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly PreviewTaskTemplate $preview,
        private readonly CreateTask $createTask,
    ) {}

    /**
     * @param  array<string, mixed>  $overrides
     * @return list<Task>
     */
    public function execute(TaskTemplate $template, User $actor, array $overrides = []): array
    {
        $this->guard->assertWrite($actor, $template->household_id);
        $preview = $this->preview->execute($template, $overrides, $actor);
        $startsAt = $preview['starts_at'];
        $frequency = $preview['recurrence_frequency'];
        $interval = $preview['recurrence_interval'];

        return DB::transaction(function () use ($template, $actor, $preview, $startsAt, $frequency, $interval): array {
            $created = [];
            foreach ($preview['items'] as $item) {
                if (! $item['enabled']) {
                    continue;
                }

                $payload = [
                    'kind' => $item['kind'],
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'category' => $item['category'],
                    'priority' => $item['priority'],
                    'maintenance_type' => $item['maintenance_type'],
                    'estimated_minutes' => $item['estimated_minutes'],
                    'inventory_item_id' => $item['inventory_item_id'],
                    'location_id' => $item['location_id'],
                    'professional_contact_id' => $item['professional_contact_id'],
                    'assigned_member_id' => $item['assigned_member_id'],
                    'template_id' => $template->id,
                    'checklist_steps' => array_map(
                        static fn (string $title): array => ['title' => $title],
                        $item['steps'],
                    ),
                ];
                if (is_string($frequency) && $frequency !== '') {
                    $payload['due_date'] = $startsAt;
                    $payload['recurrence'] = [
                        'mode' => 'fixed_calendar',
                        'frequency' => $frequency,
                        'interval' => (int) $interval,
                        'starts_at' => $startsAt,
                    ];
                }

                $created[] = $this->createTask->execute(
                    $template->household_id,
                    TaskData::fromArray($payload),
                    $actor,
                );
            }

            return $created;
        });
    }
}
