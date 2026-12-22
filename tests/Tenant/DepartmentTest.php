<?php

declare(strict_types=1);

use App\Modules\Access\Actions\AssignDepartmentsAction;
use App\Modules\Access\Actions\CreateDepartmentAction;
use App\Modules\Access\Models\Department;
use App\Modules\Access\Models\User;

/*
| Department CRUD + the M:N user scope assignment.
*/

it('assigns departments as a user scope', function () {
    $user = $this->makeUser('manager', email: 'manager@acme.test');

    [$qa, $ops] = $this->tenant->run(fn () => [
        app(CreateDepartmentAction::class)->execute(['name' => 'Quality', 'code' => 'QA'])->id,
        app(CreateDepartmentAction::class)->execute(['name' => 'Operations', 'code' => 'OPS'])->id,
    ]);

    $this->tenant->run(fn () => app(AssignDepartmentsAction::class)->execute(User::query()->find($user->id), [$qa]));

    $scope = $this->tenant->run(fn () => User::query()->find($user->id)->departments->pluck('id')->all());
    expect($scope)->toBe([$qa]);
    expect($ops)->not->toBeIn($scope);
});

it('lets an admin create and delete a department over HTTP', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->post('http://acme.localhost/settings/departments', ['name' => 'Quality', 'code' => 'QA'])
        ->assertRedirect();

    $id = $this->tenant->run(fn () => Department::query()->where('code', 'QA')->value('id'));
    expect($id)->not->toBeNull();

    $this->actingAsTenant($admin)
        ->delete("http://acme.localhost/settings/departments/{$id}")
        ->assertRedirect();

    expect($this->tenant->run(fn () => Department::query()->where('code', 'QA')->exists()))->toBeFalse();
});

it('forbids a non-admin from managing departments', function () {
    $manager = $this->makeUser('manager', email: 'manager@acme.test');

    $this->actingAsTenant($manager)
        ->post('http://acme.localhost/settings/departments', ['name' => 'Quality', 'code' => 'QA'])
        ->assertForbidden();
});
