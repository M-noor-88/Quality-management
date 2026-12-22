<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use App\Modules\Notifications\Actions\CompleteTaskAction;
use App\Modules\Notifications\Models\Task;
use App\Modules\Notifications\Support\TaskData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * "My Pending Tasks" — a user's personal work queue (assigned to them). Listing is always self-scoped
 * (everyone, including admins, sees only their own tasks); completing is limited to the assignee (or
 * an admin), enforced server-side (R-4).
 */
final class TaskController
{
    public function index(Request $request): InertiaResponse
    {
        $tasks = Task::query()
            ->with('finding')
            ->where('assignee_id', $request->user()->id)
            ->orderByRaw("(status = 'done')")          // open work first
            ->orderByRaw('due_date IS NULL')            // dated tasks before undated
            ->orderBy('due_date')
            ->orderByDesc('created_at')
            ->get();

        return Inertia::render('Tasks/Index', TaskData::forIndex($tasks));
    }

    public function complete(Request $request, Task $task, CompleteTaskAction $action): RedirectResponse
    {
        $user = $request->user();
        abort_unless($task->assignee_id === $user->id || $user->isAdmin(), 403);

        $action->execute($task);

        return back()->with('success', 'Task completed.');
    }
}
