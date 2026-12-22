<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Structure\Actions\CreateActivityAction;
use App\Modules\Structure\Actions\CreateManagementSystemAction;
use App\Modules\Structure\Actions\CreateProcessAction;
use App\Modules\Structure\Models\Activity;
use App\Modules\Tenancy\Models\Tenant;

/*
| Activities — leaves of the tree: CRUD, unique code per process, close/reopen lifecycle,
| and scoped reorder.
*/

function seedProcess(Tenant $tenant): int
{
    return $tenant->run(function (): int {
        $msId = app(CreateManagementSystemAction::class)->execute(['name' => 'Q', 'standard_code' => 'ISO 9001'])->id;
        $deptId = app(CreateDepartmentAction::class)->execute(['name' => 'Quality', 'code' => 'QA'])->id;

        return app(CreateProcessAction::class)->execute([
            'management_system_id' => $msId, 'department_id' => $deptId, 'name' => 'Audits', 'code' => 'PRC-1',
        ])->id;
    });
}

it('lets an admin create an activity and rejects a duplicate code in the same process', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $processId = seedProcess($this->tenant);

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/structure/activities', [
            'process_id' => $processId, 'name' => 'Audit schedule', 'code' => 'ACT-1',
        ])
        ->assertRedirect();
    expect($this->tenant->run(fn () => Activity::query()->where('code', 'ACT-1')->exists()))->toBeTrue();

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/structure/activities', [
            'process_id' => $processId, 'name' => 'Other', 'code' => 'ACT-1',
        ])
        ->assertSessionHasErrors('code');
});

it('closes then reopens an activity', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $processId = seedProcess($this->tenant);
    $id = $this->tenant->run(fn () => app(CreateActivityAction::class)->execute([
        'process_id' => $processId, 'name' => 'A', 'code' => 'ACT-1',
    ])->id);

    $this->actingAsTenant($admin)->post("http://acme.localhost/structure/activities/{$id}/close")->assertRedirect();
    expect($this->tenant->run(fn () => Activity::query()->find($id)->status->value))->toBe('closed');

    $this->actingAsTenant($admin)->post("http://acme.localhost/structure/activities/{$id}/reopen")->assertRedirect();
    expect($this->tenant->run(fn () => Activity::query()->find($id)->status->value))->toBe('open');
});

it('reorders activities within a process', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $processId = seedProcess($this->tenant);

    $ids = $this->tenant->run(fn () => collect(['A', 'B', 'C'])->map(
        fn (string $c) => app(CreateActivityAction::class)->execute([
            'process_id' => $processId, 'name' => $c, 'code' => "ACT-{$c}",
        ])->id
    )->all());

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/structure/activities/reorder', [
            'process_id' => $processId,
            'ordered_ids' => [$ids[2], $ids[1], $ids[0]],
        ])
        ->assertRedirect();

    $order = $this->tenant->run(fn () => Activity::query()->orderBy('sort_order')->pluck('id')->all());
    expect($order)->toBe([$ids[2], $ids[1], $ids[0]]);
});

it('deletes an activity', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $processId = seedProcess($this->tenant);
    $id = $this->tenant->run(fn () => app(CreateActivityAction::class)->execute([
        'process_id' => $processId, 'name' => 'A', 'code' => 'ACT-1',
    ])->id);

    $this->actingAsTenant($admin)->delete("http://acme.localhost/structure/activities/{$id}")->assertRedirect();
    expect($this->tenant->run(fn () => Activity::query()->find($id)))->toBeNull();
});

it('forbids a non-admin from creating an activity', function () {
    $contributor = $this->makeUser('contributor', email: 'contributor@acme.test');
    $processId = seedProcess($this->tenant);

    $this->actingAsTenant($contributor)
        ->post('http://acme.localhost/structure/activities', [
            'process_id' => $processId, 'name' => 'A', 'code' => 'ACT-1',
        ])
        ->assertForbidden();
});
