<?php

namespace App\Http\Resources\Tasks;

use App\Http\Resources\Tasks\Concerns\BuildsTaskUrls;
use App\Models\TaskDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TaskDocument */
final class TaskDocumentResource extends JsonResource
{
    use BuildsTaskUrls;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $document = $this->resource;

        return [
            'id' => $document->id,
            'task_id' => $document->task_id,
            'occurrence_id' => $document->occurrence_id,
            'kind' => $document->kind->value,
            'title' => $document->title,
            'mime' => $document->mime,
            'size' => $document->size,
            'path' => $document->path,
            'linked_document_type' => $document->linked_document_type,
            'linked_document_id' => $document->linked_document_id,
            'uploaded_by_member_id' => $document->uploaded_by_member_id,
            'uploaded_by_name' => $document->uploadedByMember?->user?->name,
            'file_url' => $document->path !== null && $document->linked_document_id === null
                ? $this->taskUrl($request, 'households.tasks.documents.file', [
                    'household' => $document->household_id,
                    'document' => $document->id,
                ], 'households/'.$document->household_id.'/tasks/documents/'.$document->id.'/file')
                : null,
            'created_at' => $document->created_at?->toISOString(),
        ];
    }
}
