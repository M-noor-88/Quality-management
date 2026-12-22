<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Support;

use App\Modules\Notifications\Models\Task;
use Illuminate\Support\Collection;

/**
 * Serializes tasks into the camelCased shapes the "My Pending Tasks" page consumes (rows + derived
 * KPI counts). Overdue is computed from the due date, never stored.
 */
final class TaskData
{
    /**
     * @param  Collection<int, Task>  $tasks
     * @return array<string, mixed>
     */
    public static function forIndex(Collection $tasks): array
    {
        return [
            'tasks' => $tasks->map(self::row(...))->values()->all(),
            'kpis' => [
                'pending' => $tasks->reject(fn (Task $t): bool => $t->status->isDone())->count(),
                'overdue' => $tasks->filter(fn (Task $t): bool => $t->isOverdue())->count(),
                'done' => $tasks->filter(fn (Task $t): bool => $t->status->isDone())->count(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function row(Task $task): array
    {
        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'status' => $task->status->value,
            'priority' => $task->priority->value,
            'dueDate' => $task->due_date?->toDateString(),
            'isOverdue' => $task->isOverdue(),
            'findingId' => $task->finding_id,
            'findingTitle' => $task->finding?->title,
            'createdAt' => $task->created_at?->toIso8601String(),
            'completedAt' => $task->completed_at?->toIso8601String(),
        ];
    }
}
