<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Access\Models\User;
use App\Modules\Notifications\Enums\TaskPriority;
use App\Modules\Notifications\Enums\TaskStatus;
use App\Modules\Notifications\Models\Task;

/**
 * Creates a task (status `pending`) assigned to a user, attributing it to the actor. Used by the
 * assignment listeners to turn a finding/CAPA assignment into trackable work.
 */
final class CreateTaskAction
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function execute(array $input, User $actor): Task
    {
        return Task::query()->create([
            'title' => $input['title'],
            'description' => $input['description'] ?? null,
            'assignee_id' => $input['assignee_id'] ?? null,
            'priority' => $input['priority'] ?? TaskPriority::Medium,
            'status' => TaskStatus::Pending,
            'due_date' => $input['due_date'] ?? null,
            'finding_id' => $input['finding_id'] ?? null,
            'corrective_action_id' => $input['corrective_action_id'] ?? null,
            'created_by' => $actor->id,
        ]);
    }
}
