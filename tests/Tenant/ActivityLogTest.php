<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Models\Role;
use Illuminate\Support\Facades\DB;

/*
| The shared LogsActivity concern (spatie) writes to the tenant's activity_log on create.
| The viewer + append-only enforcement land in Sprint 12; here we just prove it records.
*/

it('records user creation in the tenant activity_log', function () {
    $written = $this->tenant->run(function (): int {
        $before = DB::table('activity_log')->count();

        $roleId = (int) Role::query()->where('slug', 'viewer')->value('id');
        app(CreateUserAction::class)->execute('Logged User', 'logged@acme.test', 'password', $roleId);

        return DB::table('activity_log')->count() - $before;
    });

    expect($written)->toBeGreaterThan(0);
});

it('writes the activity_log row inside the tenant schema (isolated)', function () {
    $this->makeUser('viewer', email: 'v@acme.test');

    // The log lives in acme; a fresh tenant's log is empty.
    $globex = $this->provision('Globex Corporation', 'globex');
    $globexLogs = $globex->run(fn () => DB::table('activity_log')->count());

    expect($globexLogs)->toBe(0);
});
