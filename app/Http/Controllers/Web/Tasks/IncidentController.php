<?php

namespace App\Http\Controllers\Web\Tasks;

use App\Actions\Tasks\CreateIncident;
use App\Actions\Tasks\DeleteIncident;
use App\Actions\Tasks\DeleteIncidentPhoto;
use App\Actions\Tasks\LinkCorrectiveTask;
use App\Actions\Tasks\ResolveIncident;
use App\Actions\Tasks\UnlinkCorrectiveTask;
use App\Actions\Tasks\UpdateIncident;
use App\Actions\Tasks\UploadIncidentPhoto;
use App\Data\Tasks\IncidentData;
use App\Data\Tasks\ResolveIncidentData;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Tasks\Concerns\InteractsWithTasksWeb;
use App\Http\Requests\Tasks\CreateIncidentRequest;
use App\Http\Requests\Tasks\DeleteIncidentPhotoRequest;
use App\Http\Requests\Tasks\LinkCorrectiveTaskRequest;
use App\Http\Requests\Tasks\ResolveIncidentRequest;
use App\Http\Requests\Tasks\UnlinkCorrectiveTaskRequest;
use App\Http\Requests\Tasks\UpdateIncidentRequest;
use App\Http\Requests\Tasks\UploadIncidentPhotosRequest;
use App\Http\Resources\Tasks\IncidentResource;
use App\Models\Household;
use App\Models\Incident;
use App\Models\IncidentPhoto;
use App\Models\Task;
use App\Services\Tasks\TaskCommentQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Handles incident listing, registration, detail/resolution and photo serving.
 */
final class IncidentController extends Controller
{
    use InteractsWithTasksWeb;

    public function index(Request $request, Household $household): Response
    {
        $user = $this->user($request);
        $props = $this->props();
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'status' => $props->stringOrNull($request->query('status')),
            'severity' => $props->stringOrNull($request->query('severity')),
            'operational_status' => $props->stringOrNull($request->query('operational_status')),
            'inventory_item_id' => $props->stringOrNull($request->query('inventory_item_id')),
            'location_id' => $props->stringOrNull($request->query('location_id')),
            'per_page' => max(1, min(100, (int) $request->query('per_page', 15))),
        ];

        $paginator = $this->filteredQuery($household, $filters)
            ->paginate($filters['per_page'])
            ->withQueryString();
        foreach ($paginator->items() as $incident) {
            $this->loadIncidentDetail($incident);
        }

        return Inertia::render('tasks/Incidents/Index', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [['title' => 'Incidencias']])),
            'incidents' => [
                'data' => IncidentResource::collection($paginator->items())->resolve($request),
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
        ]);
    }

    public function create(Request $request, Household $household): Response
    {
        $user = $this->user($request);
        $props = $this->props();

        return Inertia::render('tasks/Incidents/Create', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [
                ['title' => 'Incidencias', 'href' => route('households.tasks.incidents.index', $household)],
                ['title' => 'Registrar incidencia'],
            ])),
            'incident' => null,
            'prefill' => $props->prefill($request),
            'options' => $props->formOptions($household, $user, $request, true),
        ]);
    }

    public function store(CreateIncidentRequest $request, Household $household, CreateIncident $action): RedirectResponse
    {
        $incident = $action->execute($household, IncidentData::fromArray($request->validated()), $this->user($request));
        $this->flashToast(__('tasks.toasts.incident_created'));

        return to_route('households.tasks.incidents.show', [$household, $incident]);
    }

    public function show(Request $request, Household $household, Incident $incident): Response
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        $user = $this->user($request);
        $props = $this->props();
        $incident = $this->loadIncidentDetail($incident);

        return Inertia::render('tasks/Incidents/Show', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [
                ['title' => 'Incidencias', 'href' => route('households.tasks.incidents.index', $household)],
                ['title' => '#'.$incident->number.' · '.$incident->title],
            ])),
            'incident' => (new IncidentResource($incident))->resolve($request),
            'comments' => app(TaskCommentQuery::class)->forIncident($incident),
            'linkable_tasks' => $props->linkableTasks($household, $incident),
            'options' => $props->formOptions($household, $user, $request, true),
        ]);
    }

    public function edit(Request $request, Household $household, Incident $incident): Response
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        $user = $this->user($request);
        $props = $this->props();
        $incident = $this->loadIncidentDetail($incident);

        return Inertia::render('tasks/Incidents/Edit', [
            ...$props->layout($household, $user, $props->breadcrumbs($household, [
                ['title' => 'Incidencias', 'href' => route('households.tasks.incidents.index', $household)],
                ['title' => '#'.$incident->number, 'href' => route('households.tasks.incidents.show', [$household, $incident])],
                ['title' => 'Editar'],
            ])),
            'incident' => (new IncidentResource($incident))->resolve($request),
            'prefill' => [],
            'options' => $props->formOptions($household, $user, $request, true),
        ]);
    }

    public function update(UpdateIncidentRequest $request, Household $household, Incident $incident, UpdateIncident $action): RedirectResponse
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        $updated = $action->execute($incident, IncidentData::fromArray($request->validated()), $this->user($request));
        $this->flashToast(__('tasks.toasts.incident_updated'));

        return to_route('households.tasks.incidents.show', [$household, $updated]);
    }

    public function resolve(ResolveIncidentRequest $request, Household $household, Incident $incident, ResolveIncident $action): RedirectResponse
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        $resolved = $action->execute($incident, ResolveIncidentData::fromArray($request->validated()), $this->user($request));
        $this->flashToast(__('tasks.toasts.incident_resolved'));

        return to_route('households.tasks.incidents.show', [$household, $resolved]);
    }

    public function destroy(Request $request, Household $household, Incident $incident, DeleteIncident $action): RedirectResponse
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        $action->execute($incident, $this->user($request));
        $this->flashToast(__('tasks.toasts.incident_deleted'));

        return to_route('households.tasks.incidents.index', $household);
    }

    public function photo(Request $request, Household $household, Incident $incident, IncidentPhoto $photo): BinaryFileResponse
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        abort_unless($photo->incident_id === $incident->id, 404);
        $disk = Storage::disk($photo->disk !== '' ? $photo->disk : 'local');
        abort_unless($disk->exists($photo->path), 404);

        return response()->file($disk->path($photo->path), [
            'Content-Type' => $photo->mime ?? 'application/octet-stream',
        ]);
    }

    public function storePhoto(UploadIncidentPhotosRequest $request, Household $household, Incident $incident, UploadIncidentPhoto $action): RedirectResponse
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        $files = [];
        if ($request->hasFile('photo')) {
            $files[] = $request->file('photo');
        }
        foreach ((array) $request->file('photos', []) as $file) {
            if ($file !== null) {
                $files[] = $file;
            }
        }
        foreach ($files as $file) {
            $action->execute($incident, $file, $this->user($request));
        }
        $this->flashToast(__('tasks.toasts.incident_photo_uploaded'));

        return to_route('households.tasks.incidents.show', [$household, $incident]);
    }

    public function destroyPhoto(DeleteIncidentPhotoRequest $request, Household $household, Incident $incident, IncidentPhoto $photo, DeleteIncidentPhoto $action): RedirectResponse
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        abort_unless($photo->incident_id === $incident->id, 404);
        $action->execute($incident, $photo, $this->user($request));
        $this->flashToast(__('tasks.toasts.incident_photo_deleted'));

        return to_route('households.tasks.incidents.show', [$household, $incident]);
    }

    public function linkTask(LinkCorrectiveTaskRequest $request, Household $household, Incident $incident, LinkCorrectiveTask $action): RedirectResponse
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        $task = Task::query()->where('household_id', $household->id)->findOrFail((string) $request->validated('task_id'));
        $action->execute($incident, $task, $this->user($request));
        $this->flashToast(__('tasks.toasts.corrective_task_linked'));

        return to_route('households.tasks.incidents.show', [$household, $incident]);
    }

    public function unlinkTask(UnlinkCorrectiveTaskRequest $request, Household $household, Incident $incident, Task $task, UnlinkCorrectiveTask $action): RedirectResponse
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        $this->assertTaskBelongsToHousehold($household, $task);
        $action->execute($incident, $task, $this->user($request));
        $this->flashToast(__('tasks.toasts.corrective_task_unlinked'));

        return to_route('households.tasks.incidents.show', [$household, $incident]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Incident>
     */
    private function filteredQuery(Household $household, array $filters): Builder
    {
        $query = Incident::query()->where('household_id', $household->id)->orderByDesc('detected_on')->orderByDesc('id');
        if (is_string($filters['search']) && $filters['search'] !== '') {
            $term = '%'.$filters['search'].'%';
            $query->where(function ($nested) use ($term): void {
                $nested->where('title', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('number', 'like', $term);
            });
        }
        foreach (['status', 'severity', 'operational_status', 'inventory_item_id', 'location_id'] as $key) {
            if (is_string($filters[$key] ?? null) && $filters[$key] !== '') {
                $query->where($key, $filters[$key]);
            }
        }

        return $query;
    }
}
