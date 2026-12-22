<?php

declare(strict_types=1);

use App\Modules\Notifications\Actions\NotifyUserAction;
use Illuminate\Support\Facades\DB;
use Tests\Support\FindingsBuilder;

/*
| Sprint 12 — in-app notifications (R-9, in-app only). Assignment raises an unread notification that
| the bell reads from shared Inertia props; the user can mark one or all read. Notifications live in
| the tenant schema (AC-5).
*/

it('raises an unread notification on assignment and exposes the count in shared props', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $scope = $this->tenant->run(fn (): array => FindingsBuilder::scope());
    $owner = $this->makeUser('manager', [$scope['dept']], 'owner@acme.test');

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/findings', [
            'title' => 'NC',
            'severity' => 'major',
            'management_system_id' => $scope['ms'],
            'department_id' => $scope['dept'],
            'owner_id' => $owner->id,
        ])
        ->assertRedirect();

    // The owner's bell shows the unread notification (shared on every Inertia response).
    $this->actingAsTenant($owner)
        ->get('http://acme.localhost/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('notifications.unread', 1));
});

it('marks a single notification read (scoped to the owner)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => app(NotifyUserAction::class)->execute($admin, ['type' => 'test', 'message' => 'Hello']));

    $notificationId = (string) $this->tenant->run(fn () => $admin->fresh()->notifications()->value('id'));

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/notifications/{$notificationId}/read")
        ->assertRedirect();

    expect($this->tenant->run(fn (): int => $admin->fresh()->unreadNotifications()->count()))->toBe(0);
});

it('marks all notifications read', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(function () use ($admin): void {
        app(NotifyUserAction::class)->execute($admin, ['type' => 'a', 'message' => 'One']);
        app(NotifyUserAction::class)->execute($admin, ['type' => 'b', 'message' => 'Two']);
    });

    expect($this->tenant->run(fn (): int => $admin->fresh()->unreadNotifications()->count()))->toBe(2);

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/notifications/read-all')
        ->assertRedirect();

    expect($this->tenant->run(fn (): int => $admin->fresh()->unreadNotifications()->count()))->toBe(0);
});

it('isolates notifications between tenants (AC-5)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => app(NotifyUserAction::class)->execute($admin, ['type' => 'x', 'message' => 'Acme']));

    $other = $this->provision('Other Co', 'other');

    expect($other->run(fn (): int => DB::table('notifications')->count()))->toBe(0);
    expect($this->tenant->run(fn (): int => $admin->fresh()->notifications()->count()))->toBe(1);
});
