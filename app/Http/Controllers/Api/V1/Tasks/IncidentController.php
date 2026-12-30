<?php

namespace App\Http\Controllers\Api\V1\Tasks;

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
use App\Enums\IncidentOperationalStatus;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Http\Controllers\Api\V1\Tasks\Concerns\InteractsWithTasksApi;
use App\Http\Controllers\Controller;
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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * API v1 parity for incidents CRUD, explicit resolution and photos.
 */
final class IncidentController extends Controller
{
    use InteractsWithTasksApi;

    public function index(Request $request, Household $household): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(IncidentStatus::class)],
            'severity' => ['nullable', Rule::enum(IncidentSeverity::class)],
            'operational_status' => ['nullable', Rule::enum(IncidentOperationalStatus::class)],
            'inventory_item_id' => ['nullable', 'uuid'],
            'location_id' => ['nullable', 'uuid'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $query = Incident::query()
            ->where('household_id', $household->id)
            ->orderByDesc('detected_on')
            ->orderByDesc('id');
        if (isset($filters['search']) && trim((string) $filters['search']) !== '') {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($nested) use ($term): void {
                $nested->where('title', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('number', 'like', $term);
            });
        }
        foreach (['status', 'severity', 'operational_status', 'inventory_item_id', 'location_id'] as $key) {
            if (isset($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 15))->withQueryString();
        foreach ($paginator->items() as $incident) {
            $this->loadIncidentDetail($incident);
        }

        return IncidentResource::collection($paginator);
    }

    public function store(CreateIncidentRequest $request, Household $household, CreateIncident $action): JsonResponse
    {
        $incident = $action->execute($household, IncidentData::fromArray($request->validated()), $this->user($request));

        return (new IncidentResource($this->loadIncidentDetail($incident)))->response()->setStatusCode(201);
    }

    public function show(Household $household, Incident $incident): IncidentResource
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);

        return new IncidentResource($this->loadIncidentDetail($incident));
    }

    public function update(UpdateIncidentRequest $request, Household $household, Incident $incident, UpdateIncident $action): IncidentResource
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        $updated = $action->execute($incident, IncidentData::fromArray($request->validated()), $this->user($request));

        return new IncidentResource($this->loadIncidentDetail($updated));
    }

    public function resolve(ResolveIncidentRequest $request, Household $household, Incident $incident, ResolveIncident $action): IncidentResource
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        $resolved = $action->execute($incident, ResolveIncidentData::fromArray($request->validated()), $this->user($request));

        return new IncidentResource($this->loadIncidentDetail($resolved));
    }

    public function destroy(Request $request, Household $household, Incident $incident, DeleteIncident $action): Response
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        $action->execute($incident, $this->user($request));

        return response()->noContent();
    }

    public function storePhoto(UploadIncidentPhotosRequest $request, Household $household, Incident $incident, UploadIncidentPhoto $action): JsonResponse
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

        return (new IncidentResource($this->loadIncidentDetail($incident->refresh())))->response()->setStatusCode(201);
    }

    public function destroyPhoto(DeleteIncidentPhotoRequest $request, Household $household, Incident $incident, IncidentPhoto $photo, DeleteIncidentPhoto $action): Response
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        abort_unless($photo->incident_id === $incident->id, 404, 'Resource not found.');
        $action->execute($incident, $photo, $this->user($request));

        return response()->noContent();
    }

    public function linkTask(LinkCorrectiveTaskRequest $request, Household $household, Incident $incident, LinkCorrectiveTask $action): IncidentResource
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        $task = Task::query()->where('household_id', $household->id)->findOrFail((string) $request->validated('task_id'));
        $action->execute($incident, $task, $this->user($request));

        return new IncidentResource($this->loadIncidentDetail($incident->refresh()));
    }

    public function unlinkTask(UnlinkCorrectiveTaskRequest $request, Household $household, Incident $incident, Task $task, UnlinkCorrectiveTask $action): IncidentResource
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        $this->assertTaskBelongsToHousehold($household, $task);
        $action->execute($incident, $task, $this->user($request));

        return new IncidentResource($this->loadIncidentDetail($incident->refresh()));
    }

    public function photo(Request $request, Household $household, Incident $incident, IncidentPhoto $photo): BinaryFileResponse
    {
        $this->assertIncidentBelongsToHousehold($household, $incident);
        abort_unless($photo->incident_id === $incident->id, 404, 'Resource not found.');
        $disk = Storage::disk($photo->disk !== '' ? $photo->disk : 'local');
        abort_unless($disk->exists($photo->path), 404, 'Resource not found.');

        return response()->file($disk->path($photo->path), [
            'Content-Type' => $photo->mime ?? 'application/octet-stream',
        ]);
    }
}
