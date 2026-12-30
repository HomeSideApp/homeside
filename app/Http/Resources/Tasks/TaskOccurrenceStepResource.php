<?php

namespace App\Http\Resources\Tasks;

use App\Models\TaskOccurrenceStep;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TaskOccurrenceStep */
final class TaskOccurrenceStepResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $step = $this->resource;

        return [
            'id' => $step->id,
            'occurrence_id' => $step->occurrence_id,
            'checklist_step_id' => $step->checklist_step_id,
            'title' => $step->checklistStep?->title,
            'completed_at' => $step->completed_at?->toISOString(),
            'completed_by_member_id' => $step->completed_by_member_id,
            'completed_by_name' => $step->completedByMember?->user?->name,
        ];
    }
}
