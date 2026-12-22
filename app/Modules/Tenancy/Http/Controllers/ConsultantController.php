<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Actions\CreateConsultantAction;
use App\Modules\Tenancy\Enums\PlatformRole;
use App\Modules\Tenancy\Http\Requests\CreateConsultantRequest;
use App\Modules\Tenancy\Http\Requests\UpdateConsultantRequest;
use App\Modules\Tenancy\Models\PlatformAuditLog;
use App\Modules\Tenancy\Models\PlatformMetric;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Manage the consulting firm's consultants (central `platform_users` with the `consultant` role) —
 * super-admin only (Anchor §5.2). Create issues a one-time temp password; deactivating flips
 * `is_active` so the consultant can no longer sign in (login filters on it) while preserving the
 * account + their authored comments/notes (cached author names stay correct). No hard delete.
 * Per-org assignment lives on the organization page.
 */
final class ConsultantController
{
    public function index(): InertiaResponse
    {
        abort_unless($this->user()->isSuperAdmin(), 403);

        return Inertia::render('Platform/Consultants/Index', [
            'consultants' => PlatformUser::query()
                ->where('role', PlatformRole::Consultant)
                ->withCount('assignedTenants')
                ->orderBy('name')
                ->get()
                ->map(static fn (PlatformUser $u): array => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'isActive' => $u->is_active,
                    'assignedCount' => (int) ($u->assigned_tenants_count ?? 0),
                    'createdAt' => $u->created_at?->toIso8601String(),
                ])
                ->all(),
        ]);
    }

    /**
     * One consultant's profile: who they are, the clients they carry and what those clients look
     * like right now, plus their own trail through the Console.
     *
     * Everything here is a **central** query — the assignment pivot, the denormalized
     * `platform_metrics` rollup and the audit table. Nothing enters a tenant schema, so opening
     * a consultant with twenty clients costs one page's worth of queries, not twenty.
     */
    public function show(PlatformUser $consultant): InertiaResponse
    {
        abort_unless($this->user()->isSuperAdmin(), 403);
        abort_unless($consultant->role === PlatformRole::Consultant, 404);

        $tenants = $consultant->assignedTenants()->orderBy('name')->get();
        $metrics = PlatformMetric::query()
            ->whereIn('tenant_id', $tenants->pluck('id'))
            ->get()
            ->keyBy('tenant_id');

        return Inertia::render('Platform/Consultants/Show', [
            'consultant' => [
                'id' => $consultant->id,
                'name' => $consultant->name,
                'email' => $consultant->email,
                'isActive' => $consultant->is_active,
                'createdAt' => $consultant->created_at?->toIso8601String(),
            ],
            'clients' => $tenants->map(static function (Tenant $tenant) use ($metrics): array {
                $metric = $metrics->get($tenant->getKey());

                return [
                    'id' => $tenant->getKey(),
                    'name' => $tenant->name,
                    'slug' => $tenant->slug,
                    'status' => $tenant->status->value,
                    'primaryStandard' => $tenant->primary_standard,
                    'openFindings' => (int) ($metric->findings_open ?? 0),
                    'overdueFindings' => (int) ($metric->findings_overdue ?? 0),
                    'usersCount' => (int) ($metric->users_count ?? 0),
                    'lastActivityAt' => $metric?->last_activity_at?->toIso8601String(),
                ];
            })->all(),
            'auditLog' => PlatformAuditLog::query()
                ->with('tenant:id,name,slug')
                ->where('platform_user_id', $consultant->getKey())
                ->latest('id')
                ->limit(20)
                ->get()
                ->map(static fn (PlatformAuditLog $log): array => [
                    'id' => $log->id,
                    'action' => $log->action->value,
                    'tenant' => $log->tenant?->name,
                    'createdAt' => $log->created_at?->toIso8601String(),
                ])
                ->all(),
        ]);
    }

    /** The edit form — name and email only (see UpdateConsultantRequest for why). */
    public function edit(PlatformUser $consultant): InertiaResponse
    {
        abort_unless($this->user()->isSuperAdmin(), 403);
        abort_unless($consultant->role === PlatformRole::Consultant, 404);

        return Inertia::render('Platform/Consultants/Edit', [
            'consultant' => [
                'id' => $consultant->id,
                'name' => $consultant->name,
                'email' => $consultant->email,
                'isActive' => $consultant->is_active,
                'createdAt' => $consultant->created_at?->toIso8601String(),
            ],
            'assignedCount' => $consultant->assignedTenants()->count(),
        ]);
    }

    public function update(UpdateConsultantRequest $request, PlatformUser $consultant): RedirectResponse
    {
        abort_unless($consultant->role === PlatformRole::Consultant, 404);

        $consultant->update([
            'name' => $request->string('name')->trim()->value(),
            'email' => $request->string('email')->trim()->value(),
        ]);

        return redirect('/consultants/'.$consultant->getKey())
            ->with('success', "{$consultant->name}’s details were updated.");
    }

    public function store(CreateConsultantRequest $request, CreateConsultantAction $action): RedirectResponse
    {
        $result = $action->execute(
            $request->string('name')->value(),
            $request->string('email')->value(),
        );

        return back()->with('temporaryPassword', [
            'email' => $result['email'],
            'password' => $result['password'],
        ]);
    }

    public function setActive(Request $request, PlatformUser $consultant): RedirectResponse
    {
        abort_unless($this->user()->isSuperAdmin(), 403);
        abort_unless($consultant->role === PlatformRole::Consultant, 404);

        $active = $request->boolean('active');
        $consultant->update(['is_active' => $active]);

        return back()->with('success', $active
            ? "{$consultant->name} was reactivated."
            : "{$consultant->name} was deactivated.");
    }

    private function user(): PlatformUser
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('platform')->user();

        return $user;
    }
}
