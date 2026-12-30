<?php

namespace App\Services\Tasks;

use App\Models\Incident;
use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Support\Collection;

/**
 * Loads comments as a threaded tree for tasks and incidents.
 */
final class TaskCommentQuery
{
    /** @return list<array<string, mixed>> */
    public function forTask(Task $task): array
    {
        return $this->tree(TaskComment::query()->where('task_id', $task->id)->get());
    }

    /** @return list<array<string, mixed>> */
    public function forIncident(Incident $incident): array
    {
        return $this->tree(TaskComment::query()->where('incident_id', $incident->id)->get());
    }

    /**
     * @param  Collection<int, TaskComment>  $comments
     * @return list<array<string, mixed>>
     */
    private function tree(Collection $comments): array
    {
        $byParent = [];
        foreach ($comments as $comment) {
            $byParent[$comment->parent_id ?? '__root'][] = $comment;
        }

        $build = function (?string $parentId) use (&$build, $byParent): array {
            $rows = [];
            foreach ($byParent[$parentId ?? '__root'] ?? [] as $comment) {
                $rows[] = [
                    'id' => $comment->id,
                    'parent_id' => $comment->parent_id,
                    'body' => $comment->body,
                    'author_member_id' => $comment->author_member_id,
                    'author_name' => $comment->authorMember?->user?->name,
                    'created_at' => $comment->created_at?->toDateTimeString(),
                    'replies' => $build($comment->id),
                ];
            }
            usort($rows, static fn (array $a, array $b): int => strcmp((string) $a['created_at'], (string) $b['created_at']));

            return $rows;
        };

        return $build(null);
    }
}
