<?php

namespace App\Models;

use App\Enums\Tasks\TaskDocumentKind;
use Database\Factories\TaskDocumentFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Document uploaded to or linked from a task or execution.
 *
 * @property string $id
 * @property string $household_id
 * @property string $task_id
 * @property string|null $occurrence_id
 * @property TaskDocumentKind $kind
 * @property string|null $title
 * @property string $disk
 * @property string|null $path
 * @property string|null $mime
 * @property int|null $size
 * @property string|null $uploaded_by_member_id
 * @property string|null $linked_document_type
 * @property string|null $linked_document_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Household $household
 * @property-read Task $task
 * @property-read TaskOccurrence|null $occurrence
 * @property-read HouseholdMember|null $uploadedByMember
 * @property-read Model|null $linkedDocument
 *
 * @mixin Model
 */
class TaskDocument extends Model
{
    /** @use HasFactory<TaskDocumentFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'household_id',
        'task_id',
        'occurrence_id',
        'kind',
        'title',
        'disk',
        'path',
        'mime',
        'size',
        'uploaded_by_member_id',
        'linked_document_type',
        'linked_document_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => TaskDocumentKind::class,
            'size' => 'integer',
        ];
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /** @return BelongsTo<Task, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** @return BelongsTo<TaskOccurrence, $this> */
    public function occurrence(): BelongsTo
    {
        return $this->belongsTo(TaskOccurrence::class, 'occurrence_id');
    }

    /** @return BelongsTo<HouseholdMember, $this> */
    public function uploadedByMember(): BelongsTo
    {
        return $this->belongsTo(HouseholdMember::class, 'uploaded_by_member_id');
    }

    /** @return MorphTo<Model, $this> */
    public function linkedDocument(): MorphTo
    {
        return $this->morphTo('linkedDocument', 'linked_document_type', 'linked_document_id');
    }
}
