<?php

declare(strict_types=1);

use App\Modules\Findings\Actions\CreateFindingAction;
use App\Modules\Notifications\Actions\CreateTaskAction;
use App\Modules\Notifications\Enums\TaskPriority;
use App\Modules\Notifications\Enums\TaskStatus;
use App\Modules\Notifications\Models\Task;
use Tests\Support\FindingsBuilder;

/*
| Sprint 12 — work assignment. Assigning a finding or a corrective action generates a task for the
| assignee (the Sprint-12 goal: a CAPA assignment → a task + a notification); completing is limited to
| the assignee/admin; tasks are confined to their tenant schema (AC-5).
*/

it('generates a task + a notification when a corrective action is assigned (the goal)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $scope = $this->tenant->run(fn (): array => FindingsBuilder::scope());
    $owner = $this->makeUser('contributor', [$scope['dept']], 'owner@acme.test');

    // Finding owned by the admin, so its own task lands on the admin (isolating the CAPA assignment).
    $findingId = (int) $this->tenant->run(fn (): int => app(CreateFindingAction::class)->execute([
        'title' => 'NC-CAPA',
        'severity' => 'major',
        'management_system_id' => $scope['ms'],
        'department_id' => $scope['dept'],
        'owner_id' => $admin->id,
    ], $admin)->id);

    // Admin assigns a corrective action to the contributor over HTTP.
    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/findings/{$findingId}/corrective-actions", [
            'owner_id' => $owner->id,
            'action_plan' => 'Fix the gap',
        ])
        ->assertRedirect()->assertSessionHasNoErrors();

    $this->tenant->run(function () use ($owner): void {
        $task = Task::query()->where('assignee_id', $owner->id)->first();
        expect($task)->not->toBeNull();
        expect($task->corrective_action_id)->not->toBeNull();
        expect($task->status)->toBe(TaskStatus::Pending);

        // …and an unread in-app notification.
        expect($owner->fresh()->notifications()->count())->toBe(1);
        expect($owner->fresh()->unreadNotifications()->count())->toBe(1);
    });
});

it('generates a task for the owner when a finding is raised (priority from severity)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $scope = $this->tenant->run(fn (): array => FindingsBuilder::scope());
    $owner = $this->makeUser('contributor', [$scope['dept']], 'owner@acme.test');

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/findings', [
            'title' => 'NC-Finding',
            'severity' => 'minor',
            'management_system_id' => $scope['ms'],
            'department_id' => $scope['dept'],
            'owner_id' => $owner->id,
        ])
        ->assertRedirect()->assertSessionHasNoErrors();

    $this->tenant->run(function () use ($owner): void {
        $task = Task::query()->where('assignee_id', $owner->id)->firstOrFail();
        expect($task->finding_id)->not->toBeNull();
        expect($task->priority)->toBe(TaskPriority::Medium); // minor → medium
        expect($owner->fresh()->unreadNotifications()->count())->toBe(1);
    });
});

it('completes a task assigned to the actor', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $taskId = (int) $this->tenant->run(fn (): int => app(CreateTaskAction::class)
        ->execute(['title' => 'Do it', 'assignee_id' => $admin->id], $admin)->id);

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/tasks/{$taskId}/complete")
        ->assertRedirect()->assertSessionHasNoErrors();

    $this->tenant->run(function () use ($taskId): void {
        $task = Task::query()->findOrFail($taskId);
        expect($task->status)->toBe(TaskStatus::Done);
        expect($task->completed_at)->not->toBeNull();
    });
});

it('forbids completing a task assigned to someone else', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $other = $this->makeUser('contributor', [], 'other@acme.test');
    $taskId = (int) $this->tenant->run(fn (): int => app(CreateTaskAction::class)
        ->execute(['title' => 'Admin only', 'assignee_id' => $admin->id], $admin)->id);

    $this->actingAsTenant($other)
        ->post("http://acme.localhost/tasks/{$taskId}/complete")
        ->assertForbidden();
});

it('scopes "My Tasks" to the current user', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $bob = $this->makeUser('contributor', [], 'bob@acme.test');

    $this->tenant->run(function () use ($admin, $bob): void {
        app(CreateTaskAction::class)->execute(['title' => 'Admin task', 'assignee_id' => $admin->id], $admin);
        app(CreateTaskAction::class)->execute(['title' => 'Bob task', 'assignee_id' => $bob->id], $admin);
    });

    $this->actingAsTenant($bob)
        ->get('http://acme.localhost/tasks')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Tasks/Index')->where('kpis.pending', 1));
});

it('isolates tasks between tenants (AC-5)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => app(CreateTaskAction::class)
        ->execute(['title' => 'Acme task', 'assignee_id' => $admin->id], $admin));

    $other = $this->provision('Other Co', 'other');

    expect($other->run(fn (): int => Task::query()->count()))->toBe(0);
    expect($this->tenant->run(fn (): int => Task::query()->count()))->toBe(1);
});
