<?php

namespace App\Http\Resources\Tasks;

use App\Http\Resources\Tasks\Concerns\BuildsTaskUrls;
use App\Models\TaskOccurrencePhoto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TaskOccurrencePhoto */
final class TaskOccurrencePhotoResource extends JsonResource
{
    use BuildsTaskUrls;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $photo = $this->resource;
        $occurrence = $photo->relationLoaded('occurrence') ? $photo->occurrence : null;

        return [
            'id' => $photo->id,
            'occurrence_id' => $photo->occurrence_id,
            'path' => $photo->path,
            'mime' => $photo->mime,
            'size' => $photo->size,
            'original_filename' => $photo->original_filename,
            'sort_order' => $photo->sort_order,
            'url' => $occurrence !== null
                ? $this->taskUrl($request, 'households.tasks.executions.photos.file', [
                    'household' => $occurrence->household_id,
                    'task' => $occurrence->task_id,
                    'photo' => $photo->id,
                ], 'households/'.$occurrence->household_id.'/tasks/executions/'.$occurrence->task_id.'/photos/'.$photo->id)
                : null,
            'created_at' => $photo->created_at?->toISOString(),
        ];
    }
}
