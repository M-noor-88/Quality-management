<?php

declare(strict_types=1);

use App\Modules\Access\Enums\Permission;
use App\Modules\Access\Enums\RoleSlug;
use App\Modules\Access\Models\Department;
use App\Modules\Access\Models\Role;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\RbacGate;
use Illuminate\Support\Collection;

/*
| The RBAC matrix — the definitive proof of the sprint (R-4). Built in-memory (no DB) so it
| exercises RbacGate exhaustively: every role × every permission × department scope.
*/

/**
 * @param  list<string>  $permissions
 * @param  list<int>  $departmentIds
 */
function rbacUser(RoleSlug $slug, array $permissions, array $departmentIds = []): User
{
    $role = new Role(['slug' => $slug->value, 'name' => $slug->label(), 'permissions' => $permissions]);

    $user = new User;
    $user->setRelation('role', $role);
    $user->setRelation(
        'departments',
        new Collection(array_map(fn (int $id) => (new Department)->forceFill(['id' => $id]), $departmentIds)),
    );

    return $user;
}

it('grants each role exactly its ERD §11 permissions (no department scope)', function () {
    $gate = new RbacGate;

    foreach (RoleSlug::cases() as $slug) {
        $granted = $slug->permissions();
        $user = rbacUser($slug, $granted);

        foreach (Permission::cases() as $permission) {
            $expected = $slug === RoleSlug::Admin || in_array($permission->value, $granted, true);

            expect($gate->allows($user, $permission->value))
                ->toBe($expected, "{$slug->value} × {$permission->value}");
        }
    }
});

it('admin bypasses every permission and every department', function () {
    $gate = new RbacGate;
    $admin = rbacUser(RoleSlug::Admin, [], departmentIds: [1]);

    foreach (Permission::cases() as $permission) {
        expect($gate->allows($admin, $permission->value, 999))->toBeTrue();
    }
});

it('scopes a non-admin to the departments they belong to', function () {
    $gate = new RbacGate;
    // Manager has `approve`, scoped to department 1 only.
    $manager = rbacUser(RoleSlug::Manager, RoleSlug::Manager->permissions(), departmentIds: [1]);

    // In-scope department → allowed.
    expect($gate->allows($manager, 'approve', 1))->toBeTrue();
    // Out-of-scope department → denied even with the permission.
    expect($gate->allows($manager, 'approve', 2))->toBeFalse();
    // A permission the role lacks → denied regardless of scope.
    expect($gate->allows($manager, 'delete', 1))->toBeFalse();
});

it('denies a permissionless viewer any write, in or out of scope', function () {
    $gate = new RbacGate;
    $viewer = rbacUser(RoleSlug::Viewer, RoleSlug::Viewer->permissions(), departmentIds: [1]);

    expect($gate->allows($viewer, 'add', 1))->toBeFalse();
    expect($gate->allows($viewer, 'view', 1))->toBeTrue();          // viewer has `view`
    expect($gate->allows($viewer, 'view_dashboard'))->toBeTrue();   // global permission
    expect($gate->denies($viewer, 'approve', 1))->toBeTrue();
});
