<?php

declare(strict_types=1);

use App\Modules\Tenancy\Actions\ResetOrgAdminPasswordAction;
use App\Modules\Tenancy\Exceptions\OrgAdminUnavailableException;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/*
| Resetting an org admin's password (R28). Roles + users now exist in the tenant schema
| (seeded at provision, Sprint 3); the test inserts an admin to reset.
*/

function seedOrgAdmin(Tenant $tenant, string $oldHash): void
{
    // `roles` are seeded at provision (Sprint 3); just insert an admin user into them.
    $tenant->run(function () use ($oldHash): void {
        $adminRoleId = (int) DB::table('roles')->where('slug', 'admin')->value('id');

        DB::table('users')->insert([
            'name' => 'Org Admin',
            'email' => 'admin@acme.test',
            'password' => $oldHash,
            'role_id' => $adminRoleId,
            'status' => 'active',
        ]);
    });
}

it('resets the org admin password and audits it', function () {
    $admin = $this->superAdmin();
    $tenant = $this->provision('Acme Manufacturing', 'acme');
    seedOrgAdmin($tenant, Hash::make('old-password'));

    $result = app(ResetOrgAdminPasswordAction::class)->execute($tenant, $admin, '127.0.0.1');

    expect($result['email'])->toBe('admin@acme.test');
    expect($result['password'])->not->toBeEmpty();

    // The stored hash now matches the new password (verified inside the tenant schema).
    $matches = $tenant->run(function () use ($result): bool {
        $hash = DB::scalar('SELECT password FROM users LIMIT 1');

        return Hash::check($result['password'], (string) $hash);
    });
    expect($matches)->toBeTrue();

    expect(
        DB::table('platform_audit_logs')
            ->where('action', 'reset_password')
            ->where('tenant_id', $tenant->id)
            ->exists()
    )->toBeTrue();
});

it('fails clearly when the org has no users provisioned yet', function () {
    $admin = $this->superAdmin();
    $tenant = $this->provision('Globex Corporation', 'globex');

    expect(fn () => app(ResetOrgAdminPasswordAction::class)->execute($tenant, $admin))
        ->toThrow(OrgAdminUnavailableException::class);
});
