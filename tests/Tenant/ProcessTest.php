<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;
use App\Modules\Structure\Models\Process;
use App\Modules\Tenancy\Models\Tenant;

/*
| Processes — the IMS intersection (D8): both FKs required, code unique per management
| system, and the gap-free scoped reorder (Arch §11.3).
*/

/** @return array{0:int,1:int} [managementSystemId, departmentId] */
function seedDimension(Tenant $tenant): array
{
    return $tenant->run(fn () => [
        app(CreateManagementSystemAction::class)->execute(['name' => 'Quality', 'standard_code' => 'ISO 9001'])->id,
        app(CreateDepartmentAction::class)->execute(['name' => 'Quality', 'code' => 'QA'])->id,
    ]);
}

it('requires BOTH a management system and a department (D8)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$msId, $deptId] = seedDimension($this->tenant);

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/structure/processes', [
            'management_system_id' => $msId, 'name' => 'P', 'code' => 'PRC-1',
        ])
        ->assertSessionHasErrors('department_id');

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/structure/processes', [
            'department_id' => $deptId, 'name' => 'P', 'code' => 'PRC-1',
        ])
        ->assertSessionHasErrors('management_system_id');

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/structure/processes', [
            'management_system_id' => $msId, 'department_id' => $deptId, 'name' => 'Audits', 'code' => 'PRC-1',
        ])
        ->assertRedirect();

    expect($this->tenant->run(fn () => Process::query()->where('code', 'PRC-1')->exists()))->toBeTrue();
});

it('enforces a unique process code per management system, not across systems', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$msId, $deptId] = seedDimension($this->tenant);
    $otherMsId = $this->tenant->run(
        fn () => app(CreateManagementSystemAction::class)->execute(['name' => 'Security', 'standard_code' => 'ISO 27001'])->id
    );

    $this->tenant->run(fn () => app(CreateProcessAction::class)->execute([
        'management_system_id' => $msId, 'department_id' => $deptId, 'name' => 'Audits', 'code' => 'PRC-1',
    ]));

    // Same code under the SAME management system → rejected.
    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/structure/processes', [
            'management_system_id' => $msId, 'department_id' => $deptId, 'name' => 'Other', 'code' => 'PRC-1',
        ])
        ->assertSessionHasErrors('code');

    // Same code under a DIFFERENT management system → allowed.
    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/structure/processes', [
            'management_system_id' => $otherMsId, 'department_id' => $deptId, 'name' => 'Other', 'code' => 'PRC-1',
        ])
        ->assertRedirect();

    expect($this->tenant->run(fn () => Process::query()->where('code', 'PRC-1')->count()))->toBe(2);
});

it('reorders within a group, ignoring foreign ids and packing gaps', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$msId, $deptId] = seedDimension($this->tenant);

    $ids = $this->tenant->run(fn () => collect(['A', 'B', 'C'])->map(
        fn (string $c) => app(CreateProcessAction::class)->execute([
            'management_system_id' => $msId, 'department_id' => $deptId, 'name' => $c, 'code' => "PRC-{$c}",
        ])->id
    )->all());

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/structure/processes/reorder', [
            'management_system_id' => $msId,
            'department_id' => $deptId,
            'ordered_ids' => [$ids[2], $ids[0], $ids[1], 999999], // 999999 is foreign → ignored
        ])
        ->assertRedirect();

    [$order, $sorts] = $this->tenant->run(fn () => [
        Process::query()->orderBy('sort_order')->pluck('id')->all(),
        Process::query()->orderBy('sort_order')->pluck('sort_order')->all(),
    ]);

    expect($order)->toBe([$ids[2], $ids[0], $ids[1]]);
    expect($sorts)->toBe([0, 1, 2]); // gap-free, 0-based
});

it('forbids a non-admin from creating a process', function () {
    $manager = $this->makeUser('manager', email: 'manager@acme.test');
    [$msId, $deptId] = seedDimension($this->tenant);

    $this->actingAsTenant($manager)
        ->post('http://acme.localhost/structure/processes', [
            'management_system_id' => $msId, 'department_id' => $deptId, 'name' => 'P', 'code' => 'PRC-1',
        ])
        ->assertForbidden();
});
