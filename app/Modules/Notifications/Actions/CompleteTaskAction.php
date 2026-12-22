<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Notifications\Enums\TaskStatus;
use App\Modules\Notifications\Models\Task;

/**
 * Marks a task `done` and stamps `completed_at`. Idempotent — completing an already-done task is a
 * no-op (no second audit row).
 */
final class CompleteTaskAction
{
    public function execute(Task $task): Task
    {
        if ($task->status->isDone()) {
            return $task;
        }

        $task->update([
            'status' => TaskStatus::Done,
            'completed_at' => now(),
        ]);

        return $task->refresh();
    }
}
