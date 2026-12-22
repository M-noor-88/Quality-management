<?php

declare(strict_types=1);

use App\Modules\Access\Http\Controllers\DepartmentController;
use App\Modules\Access\Http\Controllers\PasswordResetController;
use App\Modules\Access\Http\Controllers\TenantAuthController;
use App\Modules\Access\Http\Controllers\UserController;
use App\Modules\Analytics\Http\Controllers\ChartDataController;
use App\Modules\Analytics\Http\Controllers\DashboardLayoutController;
use App\Modules\Analytics\Http\Controllers\DashboardViewController;
use App\Modules\Analytics\Http\Controllers\HomeDashboardController;
use App\Modules\Analytics\Http\Controllers\WidgetController;
use App\Modules\Analytics\Http\Controllers\WidgetEvidenceController;
use App\Modules\Audit\Http\Controllers\AuditLogController;
use App\Modules\Evidence\Http\Controllers\EvidenceController;
use App\Modules\Findings\Http\Controllers\ConsultationController;
use App\Modules\Findings\Http\Controllers\CorrectiveActionController;
use App\Modules\Findings\Http\Controllers\FindingController;
use App\Modules\Forms\Http\Controllers\DataEntryController;
use App\Modules\Forms\Http\Controllers\FieldController;
use App\Modules\Formula\Http\Controllers\CalculatedFieldController;
use App\Modules\Notifications\Http\Controllers\NotificationController;
use App\Modules\Notifications\Http\Controllers\TaskController;
use App\Modules\Reports\Enums\ReportKey;
use App\Modules\Reports\Http\Controllers\ReportsController;
use App\Modules\SetupWizard\Http\Controllers\WizardController;
use App\Modules\Structure\Http\Controllers\ActivityController;
use App\Modules\Structure\Http\Controllers\ActivityScheduleController;
use App\Modules\Structure\Http\Controllers\ManagementSystemController;
use App\Modules\Structure\Http\Controllers\ProcessController;
use App\Modules\Structure\Http\Controllers\StructureController;
use App\Modules\Tenancy\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
| Tenant routes — middleware (subdomain identification, central-domain block, active-tenant
| check) is applied by RouteServiceProvider. Inside these closures the default DB connection
| already points at the tenant's schema, so the `web` guard authenticates tenant users.
| Registered once (not per domain), but kept unnamed for consistency — pages use paths.
*/

// Guest auth surface.
Route::get('/login', [TenantAuthController::class, 'showLogin']);
Route::post('/login', [TenantAuthController::class, 'login']);
Route::get('/forgot-password', [PasswordResetController::class, 'showForgot']);
Route::post('/forgot-password', [PasswordResetController::class, 'sendLink']);
Route::get('/reset-password', [PasswordResetController::class, 'showReset']);
Route::post('/reset-password', [PasswordResetController::class, 'reset']);

// Root → the org's branded welcome for guests, the app for signed-in users.
Route::get('/', fn () => Auth::guard('web')->check()
    ? redirect('/dashboard')
    : Inertia::render('Tenant/Welcome', [
        'tenant' => ['name' => tenant('name'), 'slug' => tenant('slug')],
    ]));

// Authenticated tenant app.
Route::middleware('auth:web')->group(function (): void {
    Route::post('/logout', [TenantAuthController::class, 'logout']);

    Route::get('/dashboard', [HomeDashboardController::class, 'index']);

    // Reports & exports (Sprint 18, C2) — fixed registers with branded PDF + Excel/CSV. All gated by
    // `rbac:view_dashboard`; each register is department-scoped server-side. The route binds ReportKey
    // (an unknown key 404s before any query). Export streams a download (not Inertia), audited.
    Route::get('/reports', [ReportsController::class, 'index'])->middleware('rbac:view_dashboard');
    Route::get('/reports/{report}', [ReportsController::class, 'show'])
        ->middleware('rbac:view_dashboard')
        ->whereIn('report', ReportKey::values());
    Route::get('/reports/{report}/export', [ReportsController::class, 'export'])
        ->middleware('rbac:view_dashboard')
        ->whereIn('report', ReportKey::values());

    // Settings — admin-only (enforced by the Policies in each controller).
    Route::get('/settings/users', [UserController::class, 'index']);
    Route::get('/settings/users/create', [UserController::class, 'create']);
    Route::post('/settings/users', [UserController::class, 'store']);
    Route::get('/settings/users/{user}/edit', [UserController::class, 'edit']);
    Route::put('/settings/users/{user}', [UserController::class, 'update']);
    Route::delete('/settings/users/{user}', [UserController::class, 'destroy']);

    Route::get('/settings/departments', [DepartmentController::class, 'index']);
    Route::post('/settings/departments', [DepartmentController::class, 'store']);
    Route::put('/settings/departments/{department}', [DepartmentController::class, 'update']);
    Route::delete('/settings/departments/{department}', [DepartmentController::class, 'destroy']);

    // Structure (admin-only via StructurePolicy) — the compliance tree. Wizard Step 1a + 2
    // and a standalone editor share these mutation endpoints.
    Route::get('/settings/structure', [StructureController::class, 'index']);

    Route::post('/structure/management-systems', [ManagementSystemController::class, 'store']);
    Route::put('/structure/management-systems/{managementSystem}', [ManagementSystemController::class, 'update']);
    Route::post('/structure/management-systems/{managementSystem}/archive', [ManagementSystemController::class, 'archive']);
    Route::post('/structure/management-systems/{managementSystem}/activate', [ManagementSystemController::class, 'activate']);

    Route::post('/structure/processes/reorder', [ProcessController::class, 'reorder']);
    Route::post('/structure/processes', [ProcessController::class, 'store']);
    Route::put('/structure/processes/{process}', [ProcessController::class, 'update']);
    Route::delete('/structure/processes/{process}', [ProcessController::class, 'destroy']);

    Route::post('/structure/activities/reorder', [ActivityController::class, 'reorder']);
    Route::post('/structure/activities', [ActivityController::class, 'store']);
    Route::put('/structure/activities/{activity}', [ActivityController::class, 'update']);
    Route::delete('/structure/activities/{activity}', [ActivityController::class, 'destroy']);
    Route::post('/structure/activities/{activity}/close', [ActivityController::class, 'close']);
    Route::post('/structure/activities/{activity}/reopen', [ActivityController::class, 'reopen']);

    // Activity schedule (admin-only via StructurePolicy::update) — the recurring cadence that drives
    // department reminders + overdue warnings. Upsert (one per activity) + clear.
    Route::post('/structure/activities/{activity}/schedule', [ActivityScheduleController::class, 'save']);
    Route::delete('/structure/activities/{activity}/schedule', [ActivityScheduleController::class, 'destroy']);

    // Dynamic fields (admin-only via FieldPolicy) — Wizard Step 3 + the Activity page.
    Route::get('/structure/activities/{activity}/fields', [FieldController::class, 'index']);
    Route::post('/structure/activities/{activity}/fields', [FieldController::class, 'store']);
    Route::post('/structure/fields/reorder', [FieldController::class, 'reorder']);
    Route::put('/structure/fields/{field}', [FieldController::class, 'update']);
    Route::delete('/structure/fields/{field}', [FieldController::class, 'destroy']);

    // Calculated fields (admin-only via CalculatedFieldPolicy) — Wizard Step 5a + the Activity
    // page (editor is Sprint 8). `preview` returns JSON for the live editor.
    Route::post('/structure/activities/{activity}/calculated-fields', [CalculatedFieldController::class, 'store']);
    Route::post('/structure/activities/{activity}/calculated-fields/preview', [CalculatedFieldController::class, 'preview']);
    Route::put('/structure/calculated-fields/{calculatedField}', [CalculatedFieldController::class, 'update']);
    Route::delete('/structure/calculated-fields/{calculatedField}', [CalculatedFieldController::class, 'destroy']);

    // Analytics — widgets & charts (Wizard Step 5b). Widget management is admin-only (WidgetPolicy);
    // the live chart-data endpoint is gated by `view_dashboard` so any dashboard viewer can read it
    // (the sanctioned JSON-fetch exception — Arch §10.1). The drag-drop dashboard builder is Sprint 10.
    Route::get('/settings/analytics', [WidgetController::class, 'index']);
    Route::post('/analytics/widgets', [WidgetController::class, 'store']);
    Route::put('/analytics/widgets/{widget}', [WidgetController::class, 'update']);
    Route::delete('/analytics/widgets/{widget}', [WidgetController::class, 'destroy']);
    Route::get('/analytics/widgets/{widget}/data', [ChartDataController::class, 'data'])->middleware('rbac:view_dashboard');
    // A Table widget's file/evidence links land here (Feature B): the link carries a stable evidence
    // id, this verifies the widget references it, then redirects to a fresh signed download URL.
    Route::get('/analytics/widgets/{widget}/evidence/{evidence}', [WidgetEvidenceController::class, 'show'])
        ->middleware('rbac:view_dashboard')
        ->whereNumber('widget')
        ->whereNumber('evidence');

    // Multi-level dashboards (Sprint 10, D3). Viewing any scope's dashboard is gated by
    // `view_dashboard`; composing (add/remove/move widgets) is admin/manager via DashboardPolicy
    // (R-4, server-side). The layout save is an XHR (debounced drag/resize) returning JSON.
    Route::get('/dashboards', [DashboardViewController::class, 'company'])->middleware('rbac:view_dashboard');
    Route::get('/dashboards/{scopeType}/{scopeId}', [DashboardViewController::class, 'show'])
        ->middleware('rbac:view_dashboard')
        ->whereIn('scopeType', ['activity', 'process', 'department', 'management_system'])
        ->whereNumber('scopeId');
    Route::post('/dashboards/{dashboard}/widgets', [DashboardLayoutController::class, 'addWidget']);
    Route::delete('/dashboards/{dashboard}/widgets/{widget}', [DashboardLayoutController::class, 'removeWidget']);
    Route::put('/dashboards/{dashboard}/layout', [DashboardLayoutController::class, 'saveLayout']);

    // Findings & corrective actions (Sprint 11) — the ISO closed loop. The list is gated by `view`
    // (department-scoped server-side); raising needs `add`; the single-approver close + reopen need
    // `close` (Auditors lack it — R16). CAPA + evidence actions need `edit` (FindingPolicy::update).
    Route::get('/findings', [FindingController::class, 'index'])->middleware('rbac:view');
    Route::get('/findings/create', [FindingController::class, 'create'])->middleware('rbac:add');
    Route::post('/findings', [FindingController::class, 'store'])->middleware('rbac:add');
    Route::get('/findings/{finding}', [FindingController::class, 'show'])->whereNumber('finding');
    Route::post('/findings/{finding}/corrective-actions', [CorrectiveActionController::class, 'store']);
    Route::post('/corrective-actions/{correctiveAction}/implement', [CorrectiveActionController::class, 'implement']);
    Route::post('/findings/{finding}/approve', [FindingController::class, 'approveAndClose']);
    Route::post('/findings/{finding}/reopen', [FindingController::class, 'reopen']);
    Route::post('/findings/{finding}/evidence', [FindingController::class, 'attachEvidence']);
    // Finding thread (Sprint 17) — an org user replies to the assigned consultant. Gated by `edit`
    // in the finding's department server-side (FindingPolicy::update, R-4).
    Route::post('/findings/{finding}/comments', [FindingController::class, 'storeComment'])->whereNumber('finding');

    // Consultation (Sprint 17) — the org-side review of consultant notes. Admin/Manager only
    // (`rbac:close`); acknowledgment is audited via the note's LogsActivity (R3.1).
    Route::get('/settings/consultation', [ConsultationController::class, 'index'])->middleware('rbac:close');
    Route::post('/settings/consultation/{note}/acknowledge', [ConsultationController::class, 'acknowledge'])
        ->whereNumber('note')
        ->middleware('rbac:close');

    // Tasks (Sprint 12) — "My Pending Tasks", a self-scoped queue. Completing is limited to the
    // assignee/admin in the controller (R-4). Generated from finding/CAPA assignment.
    Route::get('/tasks', [TaskController::class, 'index']);
    Route::post('/tasks/{task}/complete', [TaskController::class, 'complete'])->whereNumber('task');

    // In-app notifications (Sprint 12) — the bell reads from shared props; these flip read state,
    // scoped to the current user's own notifications.
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);

    // Audit log viewer (Sprint 12) — admin-only, read-only; the trail is append-only at the DB (R14).
    Route::get('/settings/audit', [AuditLogController::class, 'index']);

    // Data entry (gated by ActivityRecordPolicy: permission × department) — the operational loop.
    Route::get('/data-entry', [DataEntryController::class, 'index']);
    Route::get('/data-entry/activities/{activity}', [DataEntryController::class, 'show']);
    Route::post('/data-entry/activities/{activity}/records', [DataEntryController::class, 'store']);
    Route::put('/data-entry/records/{record}', [DataEntryController::class, 'update']);
    Route::delete('/data-entry/records/{record}', [DataEntryController::class, 'destroy']);

    // Evidence upload (XHR, returns JSON). Serving is a separate signed route below — never
    // a public path. Upload requires the `upload_evidence` permission.
    Route::post('/evidence', [EvidenceController::class, 'store'])->middleware('rbac:upload_evidence');

    // Setup Wizard (admin-only) — the org-admin onboarding flow. Steps save incrementally (D5);
    // `/setup/users` adds a team member from Step 5 (reuses the Access action, stays in the flow);
    // `/setup/activate` is Step 6's "Activate System" (flips activated_at + invites the team).
    Route::get('/setup', [WizardController::class, 'show']);
    Route::post('/setup/step', [WizardController::class, 'saveStep']);
    Route::post('/setup/users', [WizardController::class, 'storeUser']);
    Route::post('/setup/activate', [WizardController::class, 'activate']);
});

// Evidence streaming — the ONLY way evidence is served. Reachable solely via a valid temporary
// signed URL (no auth cookie required, like an S3 presigned URL); the row resolves in-tenant and
// the file is streamed off the private disk. Named so SignedUrlAction can mint it.
Route::get('/evidence/{evidence}/download', [EvidenceController::class, 'download'])
    ->middleware('signed')
    ->name('tenant.evidence.download');

// Isolation probe (AC-5) — diagnostic, never registered in production. Reads/writes a
// per-schema table to prove an HTTP request is scoped to the current tenant's schema.
if (app()->environment('local', 'testing')) {
    Route::get('/__tenant/probe', [TenantController::class, 'probeShow']);
    Route::post('/__tenant/probe', [TenantController::class, 'probeStore']);
}
