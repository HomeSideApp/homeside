<?php

namespace App\Services\Tasks;

use App\Data\Tasks\TaskDocumentData;
use App\Enums\Tasks\TaskDocumentKind;
use App\Models\EconomicDocument;
use App\Models\EconomicTransactionAttachment;
use App\Models\Task;
use App\Models\TaskDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores uploaded task/execution documents and links existing economy documents
 * without duplicating the underlying file.
 */
final class TaskDocumentStorage
{
    private const int MAX_BYTES = 10 * 1024 * 1024;

    /** @var list<string> */
    private const ALLOWED_MIMES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

    public function __construct(private readonly TasksGuard $guard) {}

    public function store(
        Task $task,
        TaskDocumentData $data,
        User $actor,
        ?string $occurrenceId = null,
    ): TaskDocument {
        $file = $data->file;
        if ($file !== null) {
            return $this->upload($task, $file, $data->kind, $data->title, $actor, $occurrenceId);
        }

        return $this->link($task, $data, $actor, $occurrenceId);
    }

    public function upload(
        Task $task,
        UploadedFile $file,
        TaskDocumentKind $kind,
        ?string $title,
        User $actor,
        ?string $occurrenceId = null,
    ): TaskDocument {
        $mime = (string) $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'file' => 'Unsupported document type.',
            ]);
        }
        if ((int) $file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'file' => 'The document is too large.',
            ]);
        }

        $member = $this->guard->member($actor, $task->household);
        $extension = Str::lower($file->getClientOriginalExtension() ?: 'bin');
        $directory = 'tasks/'.$task->household_id.'/'.$task->id.($occurrenceId !== null ? '/'.$occurrenceId : '');
        $filename = Str::uuid().'.'.$extension;
        $path = $file->storeAs($directory, $filename, 'local');

        return TaskDocument::query()->create([
            'household_id' => $task->household_id,
            'task_id' => $task->id,
            'occurrence_id' => $occurrenceId,
            'kind' => $kind,
            'title' => $title !== null && trim($title) !== '' ? trim($title) : $file->getClientOriginalName(),
            'disk' => 'local',
            'path' => $path !== false ? $path : $directory.'/'.$filename,
            'mime' => $mime,
            'size' => (int) $file->getSize(),
            'uploaded_by_member_id' => $member?->id,
        ])->load('uploadedByMember');
    }

    public function link(
        Task $task,
        TaskDocumentData $data,
        User $actor,
        ?string $occurrenceId = null,
    ): TaskDocument {
        $type = $this->normalizeType((string) $data->linkedDocumentType);
        $household = $task->household;
        $sourceId = (string) $data->linkedDocumentId;

        if ($type === EconomicDocument::class) {
            $source = EconomicDocument::query()
                ->whereKey($sourceId)
                ->where('household_id', $household->id)
                ->first();
            if ($source === null) {
                throw ValidationException::withMessages([
                    'linked_document_id' => 'The linked document is not available in this household.',
                ]);
            }
            $disk = $source->disk;
            $path = $source->path;
            $mime = $source->mime_type;
            $size = (int) $source->size;
            $fallbackTitle = $source->original_filename;
        } else {
            $source = EconomicTransactionAttachment::query()
                ->whereKey($sourceId)
                ->whereHas('transaction', fn ($query) => $query->where('household_id', $household->id))
                ->first();
            if ($source === null) {
                throw ValidationException::withMessages([
                    'linked_document_id' => 'The linked attachment is not available in this household.',
                ]);
            }
            $disk = $source->disk;
            $path = $source->path;
            $mime = $source->mime_type;
            $size = (int) $source->size;
            $fallbackTitle = $source->original_filename;
        }

        $existing = TaskDocument::query()
            ->where('task_id', $task->id)
            ->where('occurrence_id', $occurrenceId)
            ->where('linked_document_type', $type)
            ->where('linked_document_id', $source->id)
            ->first();
        if ($existing !== null) {
            return $existing->load('uploadedByMember');
        }

        $member = $this->guard->member($actor, $household);

        return TaskDocument::query()->create([
            'household_id' => $household->id,
            'task_id' => $task->id,
            'occurrence_id' => $occurrenceId,
            'kind' => $data->kind,
            'title' => $data->title !== null && trim($data->title) !== '' ? trim($data->title) : $fallbackTitle,
            'disk' => $disk,
            'path' => $path,
            'mime' => $mime,
            'size' => $size,
            'uploaded_by_member_id' => $member?->id,
            'linked_document_type' => $type,
            'linked_document_id' => $source->id,
        ])->load('uploadedByMember');
    }

    public function delete(TaskDocument $document): void
    {
        $disk = $document->disk !== '' ? $document->disk : 'local';
        $path = $document->path;
        $linked = $document->linked_document_id !== null;
        $document->delete();

        if (! $linked && is_string($path) && $path !== '' && Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }

    private function normalizeType(string $type): string
    {
        return match ($type) {
            'economic_document', EconomicDocument::class => EconomicDocument::class,
            'economic_transaction_attachment', EconomicTransactionAttachment::class => EconomicTransactionAttachment::class,
            default => throw ValidationException::withMessages([
                'linked_document_type' => 'Unsupported linked document type.',
            ]),
        };
    }
}
