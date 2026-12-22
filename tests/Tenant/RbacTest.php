<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Access\Models\User;

/*
| Route-level RBAC (the gate proven exhaustively as a unit in tests/Unit/RbacGateTest).
| Here: the EnforceRbac middleware and admin-only Policies over real HTTP.
*/

it('gates /reports by the view_dashboard permission', function () {
    $viewer = $this->makeUser('viewer', email: 'viewer@acme.test');
    $contributor = $this->makeUser('contributor', email: 'contributor@acme.test');

    $this->actingAsTenant($viewer)->get('http://acme.localhost/reports')->assertOk();
    $this->actingAsTenant($contributor)->get('http://acme.localhost/reports')->assertForbidden();
});

it('restricts user management to admins', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $manager = $this->makeUser('manager', email: 'manager@acme.test');

    $this->actingAsTenant($manager)->get('http://acme.localhost/settings/users')->assertForbidden();
    $this->actingAsTenant($admin)->get('http://acme.localhost/settings/users')->assertOk();
});

it('lets an admin create a scoped user', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $deptId = $this->tenant->run(
        fn () => app(CreateDepartmentAction::class)->execute(['name' => 'Quality', 'code' => 'QA'])->id
    );

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/settings/users', [
            'name' => 'New Hire',
            'email' => 'new@acme.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role_id' => $this->roleId('contributor'),
            'department_ids' => [$deptId],
        ])
        ->assertRedirect('/settings/users');

    $scope = $this->tenant->run(function () {
        $user = User::query()->where('email', 'new@acme.test')->first();

        return $user?->departments->pluck('id')->all();
    });

    expect($scope)->toBe([$deptId]);
});

it('forbids a non-admin from creating users', function () {
    $manager = $this->makeUser('manager', email: 'manager@acme.test');

    $this->actingAsTenant($manager)
        ->post('http://acme.localhost/settings/users', [
            'name' => 'X',
            'email' => 'x@acme.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role_id' => $this->roleId('viewer'),
        ])
        ->assertForbidden();
});
