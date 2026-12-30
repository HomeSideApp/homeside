<?php

namespace App\Http\Controllers\Api\V1\Tasks;

use App\Actions\Tasks\CreateTasksFromTemplate;
use App\Actions\Tasks\CreateTaskTemplate;
use App\Actions\Tasks\DeleteTaskTemplate;
use App\Actions\Tasks\PreviewTaskTemplate;
use App\Actions\Tasks\UpdateTaskTemplate;
use App\Data\Tasks\TaskTemplateData;
use App\Enums\RecurrenceFrequency;
use App\Enums\Tasks\TaskCategory;
use App\Http\Controllers\Api\V1\Tasks\Concerns\InteractsWithTasksApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\CreateTasksFromTemplateRequest;
use App\Http\Requests\Tasks\SaveTaskTemplateRequest;
use App\Http\Resources\Tasks\TaskResource;
use App\Http\Resources\Tasks\TaskTemplateResource;
use App\Models\Household;
use App\Models\TaskTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * API v1 parity for household-scoped template library, CRUD, preview and use.
 */
final class TemplateController extends Controller
{
    use InteractsWithTasksApi;

    public function index(Request $request, Household $household): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', Rule::enum(TaskCategory::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $query = TaskTemplate::query()
            ->where('household_id', $household->id)
            ->with(['items.inventoryItem', 'items.location', 'items.professionalContact'])
            ->orderBy('name');
        if (isset($filters['search']) && trim((string) $filters['search']) !== '') {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($nested) use ($term): void {
                $nested->where('name', 'like', $term)->orWhere('description', 'like', $term);
            });
        }
        if (isset($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        return TaskTemplateResource::collection(
            $query->paginate((int) ($filters['per_page'] ?? 20))->withQueryString(),
        );
    }

    public function store(SaveTaskTemplateRequest $request, Household $household, CreateTaskTemplate $action): JsonResponse
    {
        $template = $action->execute($household, TaskTemplateData::fromArray($request->validated()), $this->user($request));
        $template->load(['items.inventoryItem', 'items.location', 'items.professionalContact']);

        return (new TaskTemplateResource($template))->response()->setStatusCode(201);
    }

    public function show(Household $household, TaskTemplate $template): TaskTemplateResource
    {
        $this->assertHouseholdMatches($household, $template->household_id);
        $template->load(['items.inventoryItem', 'items.location', 'items.professionalContact']);

        return new TaskTemplateResource($template);
    }

    public function update(SaveTaskTemplateRequest $request, Household $household, TaskTemplate $template, UpdateTaskTemplate $action): TaskTemplateResource
    {
        $this->assertHouseholdMatches($household, $template->household_id);
        $updated = $action->execute($template, TaskTemplateData::fromArray($request->validated()), $this->user($request));
        $updated->load(['items.inventoryItem', 'items.location', 'items.professionalContact']);

        return new TaskTemplateResource($updated);
    }

    public function destroy(Request $request, Household $household, TaskTemplate $template, DeleteTaskTemplate $action): Response
    {
        $this->assertHouseholdMatches($household, $template->household_id);
        $action->execute($template, $this->user($request));

        return response()->noContent();
    }

    public function preview(Request $request, Household $household, TaskTemplate $template, PreviewTaskTemplate $action): JsonResponse
    {
        $this->assertHouseholdMatches($household, $template->household_id);
        $overrides = $request->validate([
            'starts_at' => ['nullable', 'date'],
            'recurrence_frequency' => ['nullable', Rule::enum(RecurrenceFrequency::class)],
            'recurrence_interval' => ['nullable', 'integer', 'min:1', 'max:365'],
            'assigned_member_id' => ['nullable', 'uuid'],
            'location_id' => ['nullable', 'uuid'],
            'professional_contact_id' => ['nullable', 'uuid'],
            'inventory_item_id' => ['nullable', 'uuid'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.id' => ['nullable', 'uuid'],
            'items.*.enabled' => ['sometimes', 'boolean'],
            'items.*.title' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json(['data' => $action->execute($template, $overrides, $this->user($request))]);
    }

    public function use(CreateTasksFromTemplateRequest $request, Household $household, TaskTemplate $template, CreateTasksFromTemplate $action): JsonResponse
    {
        $this->assertHouseholdMatches($household, $template->household_id);
        $tasks = $action->execute($template, $this->user($request), $request->validated());
        $resources = array_map(fn ($task): array => (new TaskResource($this->loadTaskSummary($task)))->resolve($request), $tasks);

        return response()->json(['data' => $resources], 201);
    }
}
