<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Tenancy\Enums\PlatformAuditAction;
use App\Modules\Tenancy\Exceptions\OrgAdminUnavailableException;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Resets the org admin's password inside the tenant schema and returns the new
 * temporary password for the platform user to relay (Phase 1 has no outbound mail —
 * invites are Sprint 13). Records the action centrally (R28, reset_password).
 *
 * The reset runs inside the tenant context (`$tenant->run`); the audit row is written
 * afterwards, back in the central context, because the audit table lives in `public`.
 *
 * Forward-guarded: the tenant `users`/`roles` tables arrive in Sprint 3. If they are
 * absent (or there is no admin yet) it throws OrgAdminUnavailableException.
 */
final class ResetOrgAdminPasswordAction
{
    public function __construct(private readonly RecordPlatformAudit $audit) {}

    /**
     * @return array{email: string, password: string} the admin email + new temp password
     */
    public function execute(
        Tenant $tenant,
        ?PlatformUser $actor = null,
        ?string $ip = null,
    ): array {
        $password = Str::password(16);

        /** @var array{email: string} $admin */
        $admin = $tenant->run(function () use ($password): array {
            $usersTable = DB::selectOne("SELECT to_regclass('users') AS reg")->reg;
            $rolesTable = DB::selectOne("SELECT to_regclass('roles') AS reg")->reg;

            if ($usersTable === null || $rolesTable === null) {
                throw new OrgAdminUnavailableException(
                    'This organization has no provisioned users yet.'
                );
            }

            $admin = DB::selectOne(
                "SELECT u.id, u.email
                   FROM users u
                   JOIN roles r ON r.id = u.role_id
                  WHERE r.slug = 'admin'
               ORDER BY u.id
                  LIMIT 1"
            );

            if ($admin === null) {
                throw new OrgAdminUnavailableException(
                    'This organization has no admin user to reset.'
                );
            }

            DB::update(
                'UPDATE users SET password = ?, updated_at = now() WHERE id = ?',
                [Hash::make($password), $admin->id],
            );

            return ['email' => (string) $admin->email];
        });

        $this->audit->execute(
            PlatformAuditAction::ResetPassword,
            $actor?->id,
            $tenant->id,
            ['email' => $admin['email']],
            $ip,
        );

        return ['email' => $admin['email'], 'password' => $password];
    }
}
