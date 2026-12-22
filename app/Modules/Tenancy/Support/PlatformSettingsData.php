<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Support;

use App\Modules\Tenancy\Enums\PlatformAuditAction;
use App\Modules\Tenancy\Enums\PlatformRole;
use App\Modules\Tenancy\Enums\TenantStatus;
use App\Modules\Tenancy\Models\PlatformAuditLog;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The payload behind **Account** (`/settings`) — the signed-in staff member's own Console account,
 * and (for a super admin) who else can reach the platform.
 *
 * ## Why the page exists
 *
 * `CreateConsultantAction` issues a one-time password with `Str::password(16)` for the super admin
 * to relay by hand, because Phase 1 has no outbound mail. Until this page there was **no code path
 * anywhere that changed a `platform_users` password** — no self-service form, and no
 * `/forgot-password` on the central domain (tenant users have one; the firm's own staff did not).
 * Every consultant was therefore signed in permanently on a credential their manager generated and
 * read, while the audit trail attributed client-data access to them by name.
 *
 * ## Why "never changed" is a fact here and not a guess
 *
 * `passwordChangedAt` is derived from `platform_audit_logs`, not from a column, and the absence of
 * a row would normally mean "not recorded" rather than "never happened" (§5 rule 31). Here the two
 * coincide **for a provable reason**: no code could change a platform password before this page,
 * so for every account created before it there is nothing that could have gone unrecorded. The
 * claim is safe as written and stays safe, because from now on every change writes a row. The one
 * thing that would break it is someone rewriting a hash directly in `tinker` or a seeder — out of
 * band by definition, and outside what an audit trail can be expected to see.
 *
 * ## Cost
 *
 * Central tables only — no tenant schema is entered, so the page costs the same at 20 clients and
 * at 500. The staff panel resolves "last change" and "last action" for every account in **one**
 * grouped aggregate rather than a query per person, so adding staff does not add queries.
 */
final class PlatformSettingsData
{
    /** How many of your own audit rows the trail shows. Long enough to span a working week. */
    private const TRAIL_LIMIT = 15;

    /**
     * @return array<string, mixed>
     */
    public static function build(PlatformUser $user): array
    {
        return [
            'account' => self::account($user),
            'scope' => self::scope($user),
            'security' => self::security($user),
            'trail' => self::trail($user),
            // The roster answers "who can reach every client's data", which only a super admin is
            // entitled to ask. A consultant gets null and the panel is not rendered at all.
            'staff' => $user->isSuperAdmin() ? self::staff($user) : null,
        ];
    }

    // ── Identity ────────────────────────────────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    private static function account(PlatformUser $user): array
    {
        return [
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'roleLabel' => $user->role->label(),
            'isActive' => $user->is_active,
            'createdAt' => $user->created_at?->toIso8601String(),
        ];
    }

    /**
     * What the role actually grants, counted in clients rather than named in permissions.
     *
     * Nothing else in the Console states this. The same page shows a different portfolio depending
     * on who is signed in, and a consultant had no way to find out how much of it they were seeing.
     * Archived clients are excluded because the Console's other figures exclude them too — a scope
     * statement that disagrees with the pages it describes is worse than no statement.
     *
     * @return array<string, mixed>
     */
    private static function scope(PlatformUser $user): array
    {
        if ($user->isSuperAdmin()) {
            return [
                'isSuperAdmin' => true,
                'organizations' => Tenant::query()
                    ->where('status', '!=', TenantStatus::Archived->value)
                    ->count(),
                'clients' => null,
            ];
        }

        $clients = $user->assignedTenants()
            ->where('tenants.status', '!=', TenantStatus::Archived->value)
            ->orderBy('tenants.name')
            ->get(['tenants.id', 'tenants.name', 'tenants.slug', 'tenants.status']);

        return [
            'isSuperAdmin' => false,
            'organizations' => $clients->count(),
            'clients' => $clients->map(static fn (Tenant $t): array => [
                'id' => $t->getKey(),
                'name' => $t->name,
                'slug' => $t->slug,
                'status' => $t->status->value,
            ])->all(),
        ];
    }

    // ── Security ────────────────────────────────────────────────────────────────────────────

    /**
     * The credential facts, and the two limitations the UI must not paper over.
     *
     * `canRevokeOtherSessions` is false and stated rather than omitted: sessions live in Redis and
     * `AuthenticateSession` is not registered, so changing a password cannot invalidate a session
     * opened elsewhere. A "sign out everywhere" button would be a lie; saying nothing would let the
     * reader assume it happened. `canResetByEmail` is false for the same reason — Phase 1 has no
     * outbound mail, so a locked-out staff member still needs a super admin.
     *
     * @return array<string, mixed>
     */
    private static function security(PlatformUser $user): array
    {
        $changedAt = PlatformAuditLog::query()
            ->where('platform_user_id', $user->getKey())
            ->where('action', PlatformAuditAction::ChangedPassword->value)
            ->max('created_at');

        $changed = $changedAt === null ? null : CarbonImmutable::parse($changedAt);
        $created = $user->created_at === null ? null : CarbonImmutable::parse($user->created_at);

        return [
            'passwordChangedAt' => $changed?->toIso8601String(),
            // Calendar days, not instants (§5 rule 19) — subtracting a timestamp from midnight
            // truncates, and every age would read one day short.
            'passwordAgeDays' => $changed === null
                ? null
                : (int) $changed->startOfDay()->diffInDays(CarbonImmutable::today()),
            'accountAgeDays' => $created === null
                ? null
                : (int) $created->startOfDay()->diffInDays(CarbonImmutable::today()),
            'sessionLifetimeMinutes' => (int) config('session.lifetime'),
            'canRevokeOtherSessions' => false,
            'canResetByEmail' => false,
        ];
    }

    // ── Your own trail ──────────────────────────────────────────────────────────────────────

    /**
     * The signed-in staff member's own last actions — the honest answer to "has anyone else used
     * my account", which is what people open a sessions panel to learn.
     *
     * Two differences from the portfolio feed on `/audit-log`, both deliberate:
     *
     * 1. It filters on `platform_user_id`, not on tenant. The portfolio feed scopes a consultant
     *    with `whereIn('tenant_id', …)`, which silently drops every account-scoped row — your own
     *    password change would never appear in the one place you would look for it.
     * 2. It carries `ip_address`, which `PlatformAnalyticsData::recentActivity()` deliberately
     *    withholds. Showing one staff member another's IP is surveillance; showing someone their
     *    own is the entire point — an address you do not recognise is the signal.
     *
     * @return list<array<string, mixed>>
     */
    private static function trail(PlatformUser $user): array
    {
        return PlatformAuditLog::query()
            ->with('tenant:id,name,slug')
            ->where('platform_user_id', $user->getKey())
            ->latest('id')
            ->limit(self::TRAIL_LIMIT)
            ->get()
            ->map(static fn (PlatformAuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action->value,
                'tenant' => $log->tenant?->name,
                'tenantSlug' => $log->tenant?->slug,
                'ip' => $log->ip_address,
                'createdAt' => $log->created_at?->toIso8601String(),
            ])
            ->all();
    }

    // ── Who else can reach the platform ─────────────────────────────────────────────────────

    /**
     * Every Console account, grouped by what it can reach.
     *
     * The gap this closes: `ConsultantController::index()` filters `role = consultant`, so **super
     * admins appear nowhere in the Console**. The accounts that can open any client's workspace,
     * suspend an organization and reset an org admin's password were the only ones with no page,
     * which is exactly backwards for a governance surface.
     *
     * `passwordChangedAt` and `lastActionAt` come from **one** grouped aggregate over the audit
     * table, not a query per account — the panel's cost does not grow with the roster.
     *
     * @return array<string, mixed>
     */
    private static function staff(PlatformUser $viewer): array
    {
        $users = PlatformUser::query()
            ->withCount('assignedTenants')
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        $audit = collect(DB::connection('pgsql')->select(
            'SELECT platform_user_id,'
            .' max(created_at) FILTER (WHERE action = ?) AS changed_at,'
            .' max(created_at) AS last_at'
            .' FROM platform_audit_logs'
            .' WHERE platform_user_id IS NOT NULL'
            .' GROUP BY platform_user_id',
            [PlatformAuditAction::ChangedPassword->value],
        ))->keyBy('platform_user_id');

        $rows = $users->map(static function (PlatformUser $u) use ($audit, $viewer): array {
            /** @var object{changed_at: string|null, last_at: string|null}|null $row */
            $row = $audit->get($u->getKey());

            return [
                'id' => $u->getKey(),
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role->value,
                'roleLabel' => $u->role->label(),
                'isActive' => $u->is_active,
                'isYou' => $u->getKey() === $viewer->getKey(),
                // Meaningful for a consultant only — a super admin reaches every client without an
                // assignment, so the UI must not print "0 clients" beside one and imply a gap.
                'assignedCount' => (int) ($u->assigned_tenants_count ?? 0),
                'createdAt' => $u->created_at?->toIso8601String(),
                'passwordChangedAt' => $row?->changed_at === null
                    ? null
                    : CarbonImmutable::parse($row->changed_at)->toIso8601String(),
                'lastActionAt' => $row?->last_at === null
                    ? null
                    : CarbonImmutable::parse($row->last_at)->toIso8601String(),
            ];
        });

        return [
            'rows' => $rows->all(),
            'total' => $rows->count(),
            'superAdmins' => $users->where('role', PlatformRole::SuperAdmin)->count(),
            'consultants' => $users->where('role', PlatformRole::Consultant)->count(),
            'inactive' => $users->where('is_active', false)->count(),
            // How many accounts are still on the password they were created with — the figure that
            // makes the temp-password problem countable instead of anecdotal.
            'neverChanged' => $rows->filter(
                static fn (array $r): bool => $r['passwordChangedAt'] === null
            )->count(),
        ];
    }
}
