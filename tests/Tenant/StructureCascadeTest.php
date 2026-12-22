<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;
use App\Modules\Structure\Models\Activity;
use App\Modules\Structure\Models\ManagementSystem;
use App\Modules\Structure\Models\Process;
use App\Modules\Tenancy\Models\Tenant;

/*
| ON DELETE matrix (ERD §7): deleting a management system OR a department cascades down to
| processes → activities.
*/

/** @return array{ms:int,dept:int,process:int,activity:int} */
function seedTree(Tenant $tenant): array
{
    return $tenant->run(function (): array {
        $ms = app(CreateManagementSystemAction::class)->execute(['name' => 'Q', 'standard_code' => 'ISO 9001'])->id;
        $dept = app(CreateDepartmentAction::class)->execute(['name' => 'Quality', 'code' => 'QA'])->id;
        $process = app(CreateProcessAction::class)->execute([
            'management_system_id' => $ms, 'department_id' => $dept, 'name' => 'Audits', 'code' => 'PRC-1',
        ])->id;
        $activity = app(CreateActivityAction::class)->execute([
            'process_id' => $process, 'name' => 'A', 'code' => 'ACT-1',
        ])->id;

        return ['ms' => $ms, 'dept' => $dept, 'process' => $process, 'activity' => $activity];
    });
}

it('cascades processes and activities when a management system is deleted', function () {
    $tree = seedTree($this->tenant);

    $this->tenant->run(fn () => ManagementSystem::query()->find($tree['ms'])->delete());

    expect($this->tenant->run(fn () => Process::query()->find($tree['process'])))->toBeNull();
    expect($this->tenant->run(fn () => Activity::query()->find($tree['activity'])))->toBeNull();
});

it('cascades processes when a department is deleted over HTTP', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $tree = seedTree($this->tenant);

    $this->actingAsTenant($admin)
        ->delete("http://acme.localhost/settings/departments/{$tree['dept']}")
        ->assertRedirect();

    expect($this->tenant->run(fn () => Process::query()->find($tree['process'])))->toBeNull();
    expect($this->tenant->run(fn () => Activity::query()->find($tree['activity'])))->toBeNull();
});
