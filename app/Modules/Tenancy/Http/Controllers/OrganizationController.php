<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Actions\ActivateTenantAction;
use App\Modules\Tenancy\Actions\ArchiveTenantAction;
use App\Modules\Tenancy\Actions\AssignConsultantAction;
use App\Modules\Tenancy\Actions\CreateOrgAdminAction;
use App\Modules\Tenancy\Actions\CreateOrganizationAction;
use App\Modules\Tenancy\Actions\ResetOrgAdminPasswordAction;
use App\Modules\Tenancy\Actions\SuspendTenantAction;
use App\Modules\Tenancy\Actions\UnassignConsultantAction;
use App\Modules\Tenancy\Actions\VisitTenantDashboardAction;
use App\Modules\Tenancy\Enums\PlatformRole;
use App\Modules\Tenancy\Exceptions\OrgAdminUnavailableException;
use App\Modules\Tenancy\Http\Requests\AssignConsultantRequest;
use App\Modules\Tenancy\Http\Requests\CreateOrgAdminRequest;
use App\Modules\Tenancy\Http\Requests\CreateOrganizationRequest;
use App\Modules\Tenancy\Http\Requests\UpdateOrganizationLogoRequest;
use App\Modules\Tenancy\Models\PlatformAuditLog;
use App\Modules\Tenancy\Models\PlatformMetric;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Standard;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Support\OrganizationLogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Manage client organizations from the Platform Console. State-changing actions
 * (create/suspend/activate/archive/reset) are super-admin only (Anchor §5.2);
 * listing and visiting are scoped to a consultant's assigned orgs.
 */
final class OrganizationController
{
    public function index(): InertiaResponse
    {
        $user = $this->user();

        $tenants = Tenant::query()
            // Eager-loaded so a card can name who covers the client. One extra query for the whole
            // page, not one per organization.
            ->with('consultants:id,name')
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->whereIn('id', $user->assignedTenants()->select('tenants.id')))
            ->orderBy('name')
            ->get();

        $metrics = PlatformMetric::query()
            ->whereIn('tenant_id', $tenants->pluck('id'))
            ->get()
            ->keyBy('tenant_id');

        return Inertia::render('Platform/Organizations/Index', [
            'organizations' => $tenants->map(fn (Tenant $t) => $this->row($t, $metrics->get($t->getKey()))),
        ]);
    }

    public function create(): InertiaResponse
    {
        abort_unless($this->user()->isSuperAdmin(), 403);

        return Inertia::render('Platform/Organizations/Create', [
            'standards' => Standard::activeNames(),
        ]);
    }

    public function store(CreateOrganizationRequest $request, CreateOrganizationAction $action): RedirectResponse
    {
        $tenant = $action->execute(
            $request->string('name')->value(),
            $request->string('slug')->value(),
            $request->input('primary_standard'),
            $this->user(),
            $request->ip(),
        );

        return redirect('/organizations/'.$tenant->slug)
            ->with('success', "Organization “{$tenant->name}” was onboarded.");
    }

    public function show(Request $request, Tenant $tenant): InertiaResponse
    {
        $this->authorizeAccess($tenant);

        $metric = PlatformMetric::query()->find($tenant->getKey());
        $workspaceUrl = $this->tenantUrl($request, $tenant);

        // Provisioning is queued, so right after onboarding the schema may not exist yet.
        // Detect that window centrally and skip any tenant-context read, so the page renders a
        // "provisioning" state instead of throwing TenantDatabaseDoesNotExistException.
        $provisioned = $this->isProvisioned($tenant);

        return Inertia::render('Platform/Organizations/Show', [
            'organization' => $this->row($tenant, $metric) + [
                'suspendedReason' => $tenant->suspended_reason,
                'suspendedAt' => $tenant->suspended_at?->toIso8601String(),
            ],
            // The richer rollups the profile surfaces (active_users_30d / storage_bytes stay reserved
            // and uncollected, so they're deliberately omitted rather than shown as a misleading zero).
            'metrics' => [
                'findingsOpen' => $metric->findings_open ?? 0,
                'findingsClosed' => $metric->findings_closed ?? 0,
                'findingsOverdue' => $metric->findings_overdue ?? 0,
                'closureRate' => $metric === null ? null : (float) $metric->closure_rate,
                'setupCompleted' => (bool) ($metric->setup_completed ?? false),
                'lastActivityAt' => $metric?->last_activity_at?->toIso8601String(),
                'refreshedAt' => $metric?->refreshed_at?->toIso8601String(),
                'hasMetrics' => $metric !== null,
            ],
            // Absolute URLs into the tenant's own subdomain — the org admin reaches sign-in by
            // clicking, not by hand-building the subdomain (the host varies per environment).
            'workspaceUrl' => $workspaceUrl,
            'loginUrl' => $workspaceUrl.'login',
            'canManage' => $this->user()->isSuperAdmin(),
            'provisioned' => $provisioned,
            'hasAdmin' => $provisioned && $this->hasAdmin($tenant),
            // Consultant assignment (Sprint 17) — the roster + this org's current assignees, so the
            // super admin can attach/detach a consultant. Listing-only data is harmless for any
            // staff member; the assign/unassign endpoints themselves are super-admin gated.
            'consultants' => PlatformUser::query()
                ->where('role', PlatformRole::Consultant)
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'is_active'])
                ->map(static fn (PlatformUser $u): array => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'isActive' => $u->is_active,
                ])
                ->all(),
            'assignedConsultantIds' => DB::table('consultant_assignments')
                ->where('tenant_id', $tenant->getKey())
                ->pluck('platform_user_id')
                ->all(),
            'auditLog' => PlatformAuditLog::query()
                ->with('platformUser:id,name')
                ->where('tenant_id', $tenant->getKey())
                ->latest('id')
                ->limit(20)
                ->get()
                ->map(fn (PlatformAuditLog $log) => [
                    'id' => $log->id,
                    'action' => $log->action->value,
                    'actor' => $log->platformUser?->name,
                    'properties' => $log->properties,
                    'createdAt' => $log->created_at?->toIso8601String(),
                ]),
        ]);
    }

    public function suspend(Request $request, Tenant $tenant, SuspendTenantAction $action): RedirectResponse
    {
        abort_unless($this->user()->isSuperAdmin(), 403);

        $action->execute($tenant, $request->input('reason'), $this->user(), $request->ip());

        return back()->with('success', "{$tenant->name} was suspended.");
    }

    public function activate(Request $request, Tenant $tenant, ActivateTenantAction $action): RedirectResponse
    {
        abort_unless($this->user()->isSuperAdmin(), 403);

        $action->execute($tenant, $this->user(), $request->ip());

        return back()->with('success', "{$tenant->name} was reactivated.");
    }

    public function archive(Request $request, Tenant $tenant, ArchiveTenantAction $action): RedirectResponse
    {
        abort_unless($this->user()->isSuperAdmin(), 403);

        $action->execute($tenant, $this->user(), $request->ip());

        return back()->with('success', "{$tenant->name} was archived.");
    }

    public function resetAdminPassword(Request $request, Tenant $tenant, ResetOrgAdminPasswordAction $action): RedirectResponse
    {
        abort_unless($this->user()->isSuperAdmin(), 403);

        try {
            $result = $action->execute($tenant, $this->user(), $request->ip());
        } catch (OrgAdminUnavailableException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('temporaryPassword', [
            'email' => $result['email'],
            'password' => $result['password'],
        ]);
    }

    public function createAdmin(CreateOrgAdminRequest $request, Tenant $tenant, CreateOrgAdminAction $action): RedirectResponse
    {
        abort_unless($this->user()->isSuperAdmin(), 403);
        abort_if($this->hasAdmin($tenant), 409, 'This organization already has an admin.');

        $result = $action->execute(
            $tenant,
            $request->string('name')->value(),
            $request->string('email')->value(),
            $this->user(),
            $request->ip(),
        );

        return back()->with('temporaryPassword', [
            'email' => $result['email'],
            'password' => $result['password'],
        ]);
    }

    public function assignConsultant(AssignConsultantRequest $request, Tenant $tenant, AssignConsultantAction $action): RedirectResponse
    {
        $consultant = PlatformUser::query()->findOrFail((int) $request->validated('consultant_id'));

        $action->execute($consultant, $tenant, $this->user(), $request->ip());

        return back()->with('success', "{$consultant->name} was assigned to {$tenant->name}.");
    }

    public function unassignConsultant(Request $request, Tenant $tenant, int $consultant, UnassignConsultantAction $action): RedirectResponse
    {
        abort_unless($this->user()->isSuperAdmin(), 403);

        $platformUser = PlatformUser::query()->findOrFail($consultant);

        $action->execute($platformUser, $tenant, $this->user(), $request->ip());

        return back()->with('success', "{$platformUser->name} was unassigned from {$tenant->name}.");
    }

    public function visit(Request $request, Tenant $tenant, VisitTenantDashboardAction $action): RedirectResponse
    {
        $this->authorizeAccess($tenant);

        // Audit first (R3.1), then redirect to the tenant's own subdomain (read-only peek).
        $action->execute($tenant, $this->user(), $request->ip());

        return redirect()->away($this->tenantUrl($request, $tenant));
    }

    /** Does the tenant already have an admin-role user? (Reads inside the tenant schema.) */
    private function hasAdmin(Tenant $tenant): bool
    {
        // Defensive: a tenant whose schema is still provisioning (or half-migrated) must read
        // as "no admin" rather than crash the Console.
        // Tenant::run() restores central context even when this callback throws (its schema may
        // exist before migrations finish, so `users` may be missing), so the rest of the request
        // keeps reading the central schema. We still treat any failure as "no admin".
        try {
            return (bool) $tenant->run(fn (): bool => DB::table('users')
                ->join('roles', 'roles.id', '=', 'users.role_id')
                ->where('roles.slug', 'admin')
                ->exists());
        } catch (\Throwable) {
            return false;
        }
    }

    /** Has the tenant's PostgreSQL schema been created yet? Checked centrally (no tenancy switch). */
    private function isProvisioned(Tenant $tenant): bool
    {
        return DB::selectOne(
            'SELECT 1 FROM information_schema.schemata WHERE schema_name = ?',
            [$tenant->schema_name],
        ) !== null;
    }

    private function user(): PlatformUser
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('platform')->user();

        return $user;
    }

    /**
     * Stream the organization's logo.
     *
     * Behind `auth:platform` like every other Console read — a client's mark is not public, and
     * this is why the file lives on the private disk instead of `public/storage` (see
     * `OrganizationLogo`). Streamed rather than read into memory so a 2 MB upload does not become
     * 2 MB of PHP heap per concurrent request.
     */
    public function logo(Tenant $tenant): StreamedResponse
    {
        $this->authorizeAccess($tenant);

        $path = OrganizationLogo::path($tenant);

        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            // Private: it is behind auth, so a shared proxy must not keep a copy. The URL carries
            // an `updated_at` cache-buster, so a long max-age is safe and a replaced logo is still
            // visible immediately.
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }

    /** Replace the organization's logo. Super-admin only, like every other write here. */
    public function updateLogo(UpdateOrganizationLogoRequest $request, Tenant $tenant): RedirectResponse
    {
        abort_unless($this->user()->isSuperAdmin(), 403);

        OrganizationLogo::store($tenant, $request->file('logo'));

        return back()->with('success', "{$tenant->name}’s logo was updated.");
    }

    /** Remove the logo and fall back to the monogram. */
    public function deleteLogo(Tenant $tenant): RedirectResponse
    {
        abort_unless($this->user()->isSuperAdmin(), 403);

        OrganizationLogo::delete($tenant);

        return back()->with('success', "{$tenant->name}’s logo was removed.");
    }

    private function authorizeAccess(Tenant $tenant): void
    {
        $user = $this->user();

        if ($user->isSuperAdmin()) {
            return;
        }

        abort_unless($user->assignedTenants()->whereKey($tenant->getKey())->exists(), 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Tenant $tenant, ?PlatformMetric $metric): array
    {
        return [
            'id' => $tenant->getKey(),
            'name' => $tenant->name,
            'slug' => $tenant->slug,
            'status' => $tenant->status->value,
            'primaryStandard' => $tenant->primary_standard,
            'usersCount' => $metric->users_count ?? 0,
            'dashboardsCount' => $metric->dashboards_count ?? 0,
            'standardsInUse' => $metric->standards_in_use ?? [],
            // Already loaded with the rest of the rollup — surfaced so the index can show
            // onboarding posture per row instead of only in aggregate. No extra query.
            'setupCompleted' => (bool) ($metric->setup_completed ?? false),
            'createdAt' => $tenant->created_at?->toIso8601String(),
            // The rest of the rollup row, already loaded. The index used to show a headcount and a
            // date, which cannot answer the question people actually open it with — which of these
            // clients needs me. No extra query for any of it.
            'findingsOpen' => (int) ($metric->findings_open ?? 0),
            'findingsOverdue' => (int) ($metric->findings_overdue ?? 0),
            'closureRate' => $metric?->closure_rate === null ? null : (float) $metric->closure_rate,
            'lastActivityAt' => $metric?->last_activity_at?->toIso8601String(),
            // Whether the rollup has ever seen this client. Distinguishes "0 findings" from "we
            // have not measured yet" (§5 rule 5) — the index had no way to tell them apart.
            'measured' => $metric?->refreshed_at !== null,
            'consultants' => $tenant->relationLoaded('consultants')
                ? $tenant->consultants->map(static fn (PlatformUser $c): array => [
                    'id' => $c->getKey(),
                    'name' => $c->name,
                ])->all()
                : [],
        ];
    }

    /** Build the absolute URL of the tenant's subdomain from the current central host. */
    private function tenantUrl(Request $request, Tenant $tenant): string
    {
        $host = $request->getHost();
        $base = str_starts_with($host, 'admin.') ? substr($host, 6) : $host;

        // A bare IP (e.g. 127.0.0.1) can't carry a subdomain, so the tenant link would be
        // unreachable. Fall back to `localhost`, which resolves its subdomains locally. Real
        // production hosts are domains, never IPs, so this only affects local dev.
        if (filter_var($base, FILTER_VALIDATE_IP) !== false) {
            $base = 'localhost';
        }

        $authority = $tenant->slug.'.'.$base;
        $port = $request->getPort();
        if ($port !== null && ! in_array($port, [80, 443], true)) {
            $authority .= ':'.$port;
        }

        return $request->getScheme().'://'.$authority.'/';
    }
}
