<?php

namespace App\Http\Controllers\Web\Tasks;

use App\Actions\Tasks\CreateTasksFromTemplate;
use App\Actions\Tasks\CreateTaskTemplate;
use App\Actions\Tasks\DeleteTaskTemplate;
use App\Actions\Tasks\PreviewTaskTemplate;
use App\Actions\Tasks\UpdateTaskTemplate;
use App\Data\Tasks\TaskTemplateData;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Tasks\Concerns\InteractsWithTasksWeb;
use App\Http\Requests\Tasks\CreateTasksFromTemplateRequest;
use App\Http\Requests\Tasks\SaveTaskTemplateRequest;
use App\Http\Resources\Tasks\TaskTemplateResource;
use App\Models\Household;
use App\Models\TaskTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Handles household-scoped template library, CRUD, preview and use flows.
 */
final class TemplateController extends Controller
{
    use InteractsWithTasksWeb;

    public function index(Request $request, Household $household): Response
    {
        $user = $this->user($request);
        $props = $this->props();
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'category' => $props->stringOrNull($request->query('category')),
            'per_page' => max(1, min(100, (int) $request->query('per_page', 20))),
        ];

        $query = TaskTemplate::query()
            ->where('household_id', $household->id)
            ->with(['items.inventoryItem', 'items.location', 'items.professionalContact'])
            ->orderBy('name');
        if ($filters['search'] !== '') {
            $term = '%'.$filters['search'].'%';
            $query->where(function ($nested) use ($term): void {
                $nested->where('name', 'like', $term)->orWhere('description', 'like', $term);
            });
        }
        if ($filters['category'] !== null) {
            $query->where('category', $filters['category']);
        }

        $paginator = $query->paginate($filters['per_page'])->withQueryString();

        return Inertia::render('tasks/Templates/Index', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [['title' => 'Plantillas']])),
            'templates' => [
                'data' => TaskTemplateResource::collection($paginator->items())->resolve($request),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'from' => $paginator->firstItem(),
                    'to' => $paginator->lastItem(),
                ],
                'links' => [
                    'first' => $paginator->url(1),
                    'last' => $paginator->url(max(1, $paginator->lastPage())),
                    'prev' => $paginator->previousPageUrl(),
                    'next' => $paginator->nextPageUrl(),
                ],
            ],
            'filters' => $filters,
            'categories' => $props->categories(),
        ]);
    }

    public function create(Request $request, Household $household): Response
    {
        $user = $this->user($request);
        $props = $this->props();

        return Inertia::render('tasks/Templates/Create', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [
                ['title' => 'Plantillas', 'href' => route('households.tasks.templates.index', $household)],
                ['title' => 'Nueva plantilla'],
            ])),
            'template' => null,
            'options' => $props->formOptions($household, $user, $request, true),
        ]);
    }

    public function store(SaveTaskTemplateRequest $request, Household $household, CreateTaskTemplate $action): RedirectResponse
    {
        $template = $action->execute($household, TaskTemplateData::fromArray($request->validated()), $this->user($request));
        $this->flashToast(__('tasks.toasts.template_created'));

        return to_route('households.tasks.templates.show', [$household, $template]);
    }

    public function show(Request $request, Household $household, TaskTemplate $template, PreviewTaskTemplate $preview): Response
    {
        $this->assertHouseholdOwns($household, $template->household_id);
        $user = $this->user($request);
        $props = $this->props();
        $template->load(['items.inventoryItem', 'items.location', 'items.professionalContact']);

        return Inertia::render('tasks/Templates/Preview', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [
                ['title' => 'Plantillas', 'href' => route('households.tasks.templates.index', $household)],
                ['title' => $template->name],
            ])),
            'template' => (new TaskTemplateResource($template))->resolve($request),
            'preview' => $preview->execute($template, [], $user),
            'mode' => 'show',
            'options' => $props->formOptions($household, $user, $request, true),
        ]);
    }

    public function edit(Request $request, Household $household, TaskTemplate $template): Response
    {
        $this->assertHouseholdOwns($household, $template->household_id);
        $user = $this->user($request);
        $props = $this->props();
        $template->load(['items.inventoryItem', 'items.location', 'items.professionalContact']);

        return Inertia::render('tasks/Templates/Edit', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [
                ['title' => 'Plantillas', 'href' => route('households.tasks.templates.index', $household)],
                ['title' => $template->name, 'href' => route('households.tasks.templates.show', [$household, $template])],
                ['title' => 'Editar'],
            ])),
            'template' => (new TaskTemplateResource($template))->resolve($request),
            'options' => $props->formOptions($household, $user, $request, true),
        ]);
    }

    public function update(SaveTaskTemplateRequest $request, Household $household, TaskTemplate $template, UpdateTaskTemplate $action): RedirectResponse
    {
        $this->assertHouseholdOwns($household, $template->household_id);
        $updated = $action->execute($template, TaskTemplateData::fromArray($request->validated()), $this->user($request));
        $this->flashToast(__('tasks.toasts.template_updated'));

        return to_route('households.tasks.templates.show', [$household, $updated]);
    }

    public function destroy(Request $request, Household $household, TaskTemplate $template, DeleteTaskTemplate $action): RedirectResponse
    {
        $this->assertHouseholdOwns($household, $template->household_id);
        $action->execute($template, $this->user($request));
        $this->flashToast(__('tasks.toasts.template_deleted'));

        return to_route('households.tasks.templates.index', $household);
    }

    public function preview(Request $request, Household $household, TaskTemplate $template, PreviewTaskTemplate $action): Response
    {
        $this->assertHouseholdOwns($household, $template->household_id);
        $user = $this->user($request);
        $props = $this->props();
        $template->load(['items.inventoryItem', 'items.location', 'items.professionalContact']);
        $overrides = $request->query();
        unset($overrides['household'], $overrides['template']);

        return Inertia::render('tasks/Templates/Preview', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [
                ['title' => 'Plantillas', 'href' => route('households.tasks.templates.index', $household)],
                ['title' => $template->name, 'href' => route('households.tasks.templates.show', [$household, $template])],
                ['title' => 'Previsualizar'],
            ])),
            'template' => (new TaskTemplateResource($template))->resolve($request),
            'preview' => $action->execute($template, $overrides, $user),
            'mode' => 'preview',
            'options' => $props->formOptions($household, $user, $request, true),
        ]);
    }

    public function use(CreateTasksFromTemplateRequest $request, Household $household, TaskTemplate $template, CreateTasksFromTemplate $action): RedirectResponse
    {
        $this->assertHouseholdOwns($household, $template->household_id);
        $tasks = $action->execute($template, $this->user($request), $request->validated());
        $this->flashToast(__('tasks.toasts.template_used', ['count' => count($tasks)]));

        return to_route('households.tasks.index', $household);
    }
}
