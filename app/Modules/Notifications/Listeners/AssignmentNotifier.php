<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Modules\Findings\Events\CorrectiveActionAssigned;
use App\Modules\Findings\Events\FindingAssigned;
use App\Modules\Findings\Events\FindingClosed;
use App\Modules\Notifications\Actions\CreateTaskAction;
use App\Modules\Notifications\Actions\NotifyUserAction;
use App\Modules\Notifications\Enums\TaskPriority;

/**
 * Turns Findings assignment/close events into the Sprint-12 artifacts: a task for the assignee plus
 * an in-app notification (R-9 — in-app only). Listens synchronously, so the task + notification land
 * in the same request as the assignment. Findings doesn't know this exists (event-driven, Arch §12).
 */
final class AssignmentNotifier
{
    public function __construct(
        private readonly CreateTaskAction $createTask,
        private readonly NotifyUserAction $notify,
    ) {}

    public function handle(object $event): void
    {
        match (true) {
            $event instanceof FindingAssigned => $this->onFindingAssigned($event),
            $event instanceof CorrectiveActionAssigned => $this->onCorrectiveActionAssigned($event),
            $event instanceof FindingClosed => $this->onFindingClosed($event),
            default => null,
        };
    }

    private function onFindingAssigned(FindingAssigned $event): void
    {
        $finding = $event->finding;
        $owner = $finding->owner;
        if ($owner === null) {
            return;
        }

        $task = $this->createTask->execute([
            'title' => "Address finding: {$finding->title}",
            'assignee_id' => $owner->id,
            'priority' => TaskPriority::fromSeverity($finding->severity),
            'due_date' => $finding->due_date,
            'finding_id' => $finding->id,
        ], $event->actor);

        $this->notify->execute($owner, [
            'type' => 'finding_assigned',
            'title' => $finding->title,
            'message' => "You were assigned a finding: {$finding->title}",
            'taskId' => $task->id,
            'findingId' => $finding->id,
            'url' => "/findings/{$finding->id}",
        ]);
    }

    private function onCorrectiveActionAssigned(CorrectiveActionAssigned $event): void
    {
        $capa = $event->correctiveAction;
        $owner = $capa->owner;
        if ($owner === null) {
            return;
        }

        $finding = $capa->finding;
        $suffix = $finding !== null ? ": {$finding->title}" : '';

        $task = $this->createTask->execute([
            'title' => "Implement corrective action{$suffix}",
            'assignee_id' => $owner->id,
            'priority' => $finding !== null ? TaskPriority::fromSeverity($finding->severity) : TaskPriority::Medium,
            'due_date' => $capa->target_date,
            'finding_id' => $capa->finding_id,
            'corrective_action_id' => $capa->id,
        ], $event->actor);

        $this->notify->execute($owner, [
            'type' => 'corrective_action_assigned',
            'title' => $finding?->title ?? 'Corrective action',
            'message' => "You were assigned a corrective action{$suffix}",
            'taskId' => $task->id,
            'findingId' => $capa->finding_id,
            'correctiveActionId' => $capa->id,
            'url' => $capa->finding_id !== null ? "/findings/{$capa->finding_id}" : '/tasks',
        ]);
    }

    private function onFindingClosed(FindingClosed $event): void
    {
        $finding = $event->finding;
        $owner = $finding->owner;
        if ($owner === null) {
            return;
        }

        $this->notify->execute($owner, [
            'type' => 'finding_closed',
            'title' => $finding->title,
            'message' => "Finding closed: {$finding->title}",
            'findingId' => $finding->id,
            'url' => "/findings/{$finding->id}",
        ]);
    }
}
