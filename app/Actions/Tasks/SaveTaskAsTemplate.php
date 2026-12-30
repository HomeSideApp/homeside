<?php

namespace App\Actions\Tasks;

use App\Data\Tasks\TaskTemplateData;
use App\Models\Task;
use App\Models\TaskTemplate;
use App\Models\User;
use App\Services\Tasks\TasksGuard;
use Illuminate\Validation\ValidationException;

/**
 * Saves a task configuration as a household-scoped template, creating or
 * updating the template when an existing template is supplied.
 */
final class SaveTaskAsTemplate
{
    public function __construct(
        private readonly TasksGuard $guard,
        private readonly CreateTaskTemplate $createTemplate,
        private readonly UpdateTaskTemplate $updateTemplate,
    ) {}

    public function execute(
        Task $task,
        User $actor,
        ?string $name = null,
        ?string $description = null,
        ?string $suggestedFrequency = null,
        ?TaskTemplate $template = null,
    ): TaskTemplate {
        $this->guard->assertWrite($actor, $task->household_id);

        $task->loadMissing('checklistSteps');
        $steps = $task->checklistSteps->pluck('title')->values()->all();
        $templateName = $name !== null && trim($name) !== '' ? trim($name) : $task->title;
        $templateDescription = $description ?? $task->description;
        $frequencyLabel = $suggestedFrequency
            ?? ($task->recurrence_frequency !== null ? $task->recurrence_frequency->value : null);

        $data = TaskTemplateData::fromArray([
            'name' => $templateName,
            'description' => $templateDescription,
            'category' => $task->category?->value,
            'suggested_frequency' => $frequencyLabel,
            'recurrence_frequency' => $task->recurrence_frequency?->value,
            'recurrence_interval' => $task->recurrence_interval,
            'items' => [[
                'position' => 0,
                'kind' => $task->kind->value,
                'title' => $task->title,
                'description' => $task->description,
                'category' => $task->category?->value,
                'priority' => $task->priority->value,
                'maintenance_type' => $task->maintenance_type?->value,
                'estimated_minutes' => $task->estimated_minutes,
                'inventory_item_id' => $task->inventory_item_id,
                'location_id' => $task->location_id,
                'professional_contact_id' => $task->professional_contact_id,
                'steps' => $steps,
            ]],
        ]);

        if ($template !== null) {
            if ($template->household_id !== $task->household_id) {
                throw ValidationException::withMessages([
                    'template' => 'The template does not belong to this household.',
                ]);
            }

            return $this->updateTemplate->execute($template, $data, $actor);
        }

        return $this->createTemplate->execute($task->household_id, $data, $actor);
    }
}
