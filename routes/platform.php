<?php

declare(strict_types=1);

use App\Modules\Tenancy\Http\Controllers\ConsultantController;
use App\Modules\Tenancy\Http\Controllers\ConsultationController;
use App\Modules\Tenancy\Http\Controllers\CoverageController;
use App\Modules\Tenancy\Http\Controllers\LeadController;
use App\Modules\Tenancy\Http\Controllers\OnboardingController;
use App\Modules\Tenancy\Http\Controllers\OrganizationController;
use App\Modules\Tenancy\Http\Controllers\PlatformAuditLogController;
use App\Modules\Tenancy\Http\Controllers\PlatformAuthController;
use App\Modules\Tenancy\Http\Controllers\PlatformDashboardController;
use App\Modules\Tenancy\Http\Controllers\PlatformHealthController;
use App\Modules\Tenancy\Http\Controllers\PlatformSettingsController;
use App\Modules\Tenancy\Http\Controllers\StandardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
| Platform Console — QMS staff manage client organizations from the central
| domain (admin.qms.example in production). Registered once per central domain by
| RouteServiceProvider, so routes stay unnamed (reached by path) to avoid
| duplicate-name collisions. The `platform` guard is isolated from the tenant `web` guard.
*/

// Guest auth surface.
Route::get('/login', [PlatformAuthController::class, 'showLogin']);
Route::post('/login', [PlatformAuthController::class, 'login']);
Route::post('/logout', [PlatformAuthController::class, 'logout']);

// Central root → the public landing for guests, the console for signed-in staff.
Route::get('/', fn () => Auth::guard('platform')->check()
    ? redirect('/dashboard')
    : Inertia::render('Welcome'));

// Authenticated console.
Route::middleware('auth:platform')->group(function (): void {
    Route::get('/dashboard', [PlatformDashboardController::class, 'index']);
    Route::post('/dashboard/refresh-metrics', [PlatformDashboardController::class, 'refresh']);

    // Onboarding pipeline — every client that has not yet reached a working quality system, on the
    // stage it has actually got to. Read-only and fully derived from the existing rollup.
    Route::get('/onboarding', [OnboardingController::class, 'index']);

    // Portfolio audit log (Sprint 19) — the scoped activity stream, moved out of the dashboard.
    Route::get('/audit-log', [PlatformAuditLogController::class, 'index']);

    // Coverage — which clients have no consultant, which have one who has gone quiet, and what the
    // roster is carrying. Super-admin only, enforced in the controller.
    Route::get('/coverage', [CoverageController::class, 'index']);

    // System health — is the platform itself working? Rollup freshness, background jobs, evidence
    // storage and seat adoption. Super-admin only, enforced in the controller. Read-only: its
    // "refresh now" reuses /dashboard/refresh-metrics above rather than adding a second endpoint.
    //
    // NOT `/health`: that path is the universal load-balancer probe in routes/web.php, and this
    // file is registered first, so a Console page there would shadow the probe on every central
    // domain and answer a redirect to /login instead of its JSON. The rail's SOON entry had
    // guessed `/health`; the route table is what settles it.
    Route::get('/system-health', [PlatformHealthController::class, 'index']);

    // Account — your own Console account: name, email, password, your audit trail, and (super
    // admin only, withheld in the payload rather than at the route) the platform staff roster.
    //
    // NOT super-admin only. Consultants are created with a one-time password by
    // CreateConsultantAction and have no other way to replace it, so they are exactly the people
    // who need this page. Bare `/settings` is free on the central domain — the fifteen
    // `settings/*` routes belong to routes/tenant.php and are constrained to tenant subdomains
    // (checked against `route:list`, per the /health collision in DESIGN-PROGRESS.md §5 rule 37).
    // Both writes verify the current password, which makes them credential-checking endpoints:
    // someone at an unlocked, already-signed-in machine could otherwise guess their way to
    // *changing* the password and keep the account. Same limit as the public leads form.
    Route::get('/settings', [PlatformSettingsController::class, 'index']);
    Route::put('/settings/profile', [PlatformSettingsController::class, 'updateProfile'])
        ->middleware('throttle:6,1');
    Route::put('/settings/password', [PlatformSettingsController::class, 'updatePassword'])
        ->middleware('throttle:6,1');

    Route::get('/organizations', [OrganizationController::class, 'index']);
    Route::get('/organizations/create', [OrganizationController::class, 'create']);
    Route::post('/organizations', [OrganizationController::class, 'store']);
    Route::get('/organizations/{tenant:slug}', [OrganizationController::class, 'show']);
    Route::get('/organizations/{tenant:slug}/visit', [OrganizationController::class, 'visit']);

    // Organization logo. Served through the app rather than from public/storage: production is
    // cPanel shared hosting where a storage symlink is fragile, and a client's mark belongs behind
    // the same auth as every other Console read. Upload/remove are super-admin only.
    Route::get('/organizations/{tenant:slug}/logo', [OrganizationController::class, 'logo']);
    Route::post('/organizations/{tenant:slug}/logo', [OrganizationController::class, 'updateLogo']);
    Route::delete('/organizations/{tenant:slug}/logo', [OrganizationController::class, 'deleteLogo']);
    Route::post('/organizations/{tenant:slug}/suspend', [OrganizationController::class, 'suspend']);
    Route::post('/organizations/{tenant:slug}/activate', [OrganizationController::class, 'activate']);
    Route::post('/organizations/{tenant:slug}/archive', [OrganizationController::class, 'archive']);
    Route::post('/organizations/{tenant:slug}/create-admin', [OrganizationController::class, 'createAdmin']);
    Route::post('/organizations/{tenant:slug}/reset-admin-password', [OrganizationController::class, 'resetAdminPassword']);

    // Consultant assignment (Sprint 17) — super-admin only (enforced in the controller/request).
    Route::post('/organizations/{tenant:slug}/consultants', [OrganizationController::class, 'assignConsultant']);
    Route::delete('/organizations/{tenant:slug}/consultants/{consultant}', [OrganizationController::class, 'unassignConsultant'])
        ->whereNumber('consultant');

    // Standards catalog (Sprint 17 follow-up) — the curated list onboarding + tenant setup pick from
    // (super-admin only). Create / rename / activate-deactivate; no hard delete.
    Route::get('/standards', [StandardController::class, 'index']);
    Route::post('/standards', [StandardController::class, 'store']);
    Route::put('/standards/{standard}', [StandardController::class, 'update'])->whereNumber('standard');
    Route::patch('/standards/{standard}/active', [StandardController::class, 'setActive'])->whereNumber('standard');

    // Contact-us inbox (super-admin only, enforced in the controller) — prospects from the public
    // marketing site; mark each handled once followed up.
    Route::get('/leads', [LeadController::class, 'index']);
    Route::patch('/leads/{lead}/handled', [LeadController::class, 'setHandled'])->whereNumber('lead');

    // Consultant management (Sprint 17) — the firm's consultant roster (super-admin only, enforced
    // in the controller/request). Create issues a one-time temp password; deactivate flips is_active.
    Route::get('/consultants', [ConsultantController::class, 'index']);
    Route::post('/consultants', [ConsultantController::class, 'store']);
    Route::get('/consultants/{consultant}', [ConsultantController::class, 'show'])
        ->whereNumber('consultant');
    Route::get('/consultants/{consultant}/edit', [ConsultantController::class, 'edit'])
        ->whereNumber('consultant');
    Route::put('/consultants/{consultant}', [ConsultantController::class, 'update'])
        ->whereNumber('consultant');
    Route::patch('/consultants/{consultant}/active', [ConsultantController::class, 'setActive'])
        ->whereNumber('consultant');

    // Consultation (Sprint 17) — the consultant's read-only client workspace. Each action re-checks
    // assignment scope (R2) then enters the tenant schema server-side; opening a client is audited.
    Route::get('/consultation', [ConsultationController::class, 'index']);
    Route::get('/consultation/{tenant:slug}', [ConsultationController::class, 'show']);
    Route::get('/consultation/{tenant:slug}/records', [ConsultationController::class, 'records']);
    Route::get('/consultation/{tenant:slug}/findings/{finding}', [ConsultationController::class, 'showFinding'])
        ->whereNumber('finding');
    Route::post('/consultation/{tenant:slug}/findings/{finding}/comments', [ConsultationController::class, 'storeComment'])
        ->whereNumber('finding');
    Route::post('/consultation/{tenant:slug}/notes', [ConsultationController::class, 'storeNote']);
});
