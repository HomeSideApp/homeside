<?php

namespace App\Http\Resources\Tasks;

use App\Models\TaskComment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TaskComment */
final class TaskCommentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $comment = $this->resource;
        $replies = $comment->relationLoaded('replies') ? $comment->replies : collect();

        return [
            'id' => $comment->id,
            'parent_id' => $comment->parent_id,
            'task_id' => $comment->task_id,
            'incident_id' => $comment->incident_id,
            'body' => $comment->body,
            'author_member_id' => $comment->author_member_id,
            'author_name' => $comment->authorMember?->user?->name,
            'created_at' => $comment->created_at?->toISOString(),
            'replies' => self::collection($replies)->resolve($request),
        ];
    }
}
