<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Analytics\Services\OverviewMetrics;
use App\Modules\Findings\Actions\AddConsultationNoteAction;
use App\Modules\Findings\Actions\PostFindingCommentAction;
use App\Modules\Findings\Enums\FindingCommentAuthorKind;
use App\Modules\Findings\Models\ConsultationNote;
use App\Modules\Findings\Models\Finding;
use App\Modules\Findings\Support\ConsultationNotesData;
use App\Modules\Findings\Support\FindingData;
use App\Modules\Forms\Enums\RecordStatus;
use App\Modules\Forms\Support\FieldData;
use App\Modules\Forms\Support\RecordData;
use App\Modules\Forms\Support\RecordFilters;
use App\Modules\Structure\Models\Activity;
use App\Modules\Structure\Models\ManagementSystem;
use App\Modules\Tenancy\Actions\RecordPlatformAudit;
use App\Modules\Tenancy\Enums\PlatformAuditAction;
use App\Modules\Tenancy\Http\Requests\StoreConsultationCommentRequest;
use App\Modules\Tenancy\Http\Requests\StoreConsultationNoteRequest;
use App\Modules\Tenancy\Models\PlatformMetric;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Consultant consultation, run from the central Platform Console (Sprint 17, Anchor Scenario 8). A
 * consultant has no tenant-subdomain login — instead every action here re-checks `assignedTenants()`
 * (R2) and then enters the client's schema server-side via `$tenant->run(...)` (the same proven
 * pattern as RefreshPlatformMetricsJob) to read Findings read-only and write comments/notes. The
 * consultant can change nothing else: no edit/structure/evidence route is exposed to the platform
 * guard. Opening a client is audited (R3.1).
 */
final class ConsultationController
{
    public function __construct(private readonly RecordPlatformAudit $audit) {}

    /** The consultant's assigned clients (super admin sees all). */
    public function index(): InertiaResponse
    {
        $user = $this->user();

        $tenants = Tenant::query()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->whereIn('id', $user->assignedTenants()->select('tenants.id')))
            ->orderBy('name')
            ->get();

        $metrics = PlatformMetric::query()
            ->whereIn('tenant_id', $tenants->pluck('id'))
            ->get()
            ->keyBy('tenant_id');

        return Inertia::render('Platform/Consultation/Index', [
            'clients' => $tenants->map(function (Tenant $t) use ($metrics): array {
                $metric = $metrics->get($t->getKey());

                return [
                    'id' => $t->getKey(),
                    'name' => $t->name,
                    'slug' => $t->slug,
                    'status' => $t->status->value,
                    'primaryStandard' => $t->primary_standard,
                    'openFindings' => $metric->findings_open ?? 0,
                    'usersCount' => $metric->users_count ?? 0,
                ];
            })->all(),
        ]);
    }

    /** Enter a client read-only (audited) — its findings list + the consultation notes board. */
    public function show(Request $request, Tenant $tenant): InertiaResponse
    {
        $this->authorizeAccess($tenant);

        $this->audit->execute(
            PlatformAuditAction::OpenedConsultation,
            $this->user()->id,
            $tenant->id,
            ['slug' => $tenant->slug],
            $request->ip(),
        );

        $metric = PlatformMetric::query()->where('tenant_id', $tenant->getKey())->first();

        /** @var array{overview: array<string, mixed>, findings: list<array<string, mixed>>, notes: list<array<string, mixed>>, standards: list<array{id: int, name: string}>} $data */
        $data = $tenant->run(fn (): array => [
            'overview' => app(OverviewMetrics::class)->forOrganization(),
            'findings' => Finding::query()
                ->with(['department', 'owner'])
                ->withCount('comments')
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (Finding $f): array => [
                    ...FindingData::row($f),
                    'commentsCount' => (int) ($f->comments_count ?? 0),
                ])
                ->all(),
            'notes' => ConsultationNote::query()
                ->with(['managementSystem', 'acknowledgedBy'])
                ->orderByDesc('id')
                ->get()
                ->map(ConsultationNotesData::row(...))
                ->all(),
            'standards' => ManagementSystem::query()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(static fn (ManagementSystem $m): array => ['id' => $m->id, 'name' => $m->name])
                ->all(),
        ]);

        return Inertia::render('Platform/Consultation/Show', [
            'organization' => [
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'status' => $tenant->status->value,
                'primaryStandard' => $tenant->primary_standard,
                'usersCount' => $metric->users_count ?? 0,
            ],
            ...$data,
        ]);
    }

    /**
     * A read-only browser of the client's entered data (Sprint expansion). The consultant picks an
     * activity and reviews its records with the same date / contributor / status filters as the
     * org's own data-entry screen — reusing RecordData + FieldData inside the tenant schema. No
     * mutation is exposed; the client open (above) already carries the audit.
     */
    public function records(Request $request, Tenant $tenant): InertiaResponse
    {
        $this->authorizeAccess($tenant);

        $validated = $request->validate([
            'activity' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'created_by' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_column(RecordStatus::cases(), 'value'))],
        ]);
        $filters = RecordFilters::fromArray($validated);
        $requestedActivity = isset($validated['activity']) ? (int) $validated['activity'] : null;

        /** @var array<string, mixed> $payload */
        $payload = $tenant->run(function () use ($requestedActivity, $filters): array {
            $activities = Activity::query()
                ->with(['process.managementSystem', 'process.department'])
                ->orderBy('sort_order')->orderBy('id')
                ->get()
                ->map(static fn (Activity $a): array => [
                    'id' => $a->id,
                    'name' => $a->name,
                    'context' => collect([
                        $a->process?->managementSystem?->name,
                        $a->process?->department?->name,
                        $a->process?->name,
                    ])->filter()->join(' › '),
                ])
                ->all();

            $selectedId = $requestedActivity ?? ($activities[0]['id'] ?? null);

            return [
                'activities' => $activities,
                'selectedActivityId' => $selectedId,
                'fields' => $selectedId !== null ? FieldData::forActivity($selectedId) : [],
                'records' => $selectedId !== null ? RecordData::forActivity($selectedId, $filters) : [],
                'filterOptions' => $selectedId !== null
                    ? RecordData::filterOptions($selectedId)
                    : ['users' => [], 'statuses' => []],
            ];
        });

        return Inertia::render('Platform/Consultation/Records', [
            'organization' => ['name' => $tenant->name, 'slug' => $tenant->slug, 'status' => $tenant->status->value],
            'filters' => $filters->toArray(),
            ...$payload,
        ]);
    }

    /** A single finding read-only, with its discussion thread + composer. */
    public function showFinding(Tenant $tenant, int $finding): InertiaResponse
    {
        $this->authorizeAccess($tenant);

        /** @var array<string, mixed> $payload */
        $payload = $tenant->run(function () use ($finding): array {
            /** @var Finding $model */
            $model = Finding::query()
                ->with(['managementSystem', 'department', 'owner', 'raisedBy', 'comments'])
                ->findOrFail($finding);

            return [
                ...FindingData::row($model),
                'clauseRef' => $model->clause_ref,
                'description' => $model->description,
                'raisedBy' => $model->raisedBy?->name,
                'createdAt' => $model->created_at?->toIso8601String(),
                'comments' => FindingData::comments($model),
            ];
        });

        return Inertia::render('Platform/Consultation/Finding', [
            'organization' => ['name' => $tenant->name, 'slug' => $tenant->slug, 'status' => $tenant->status->value],
            'finding' => $payload,
        ]);
    }

    /** A consultant comments on a finding (writes inside the tenant schema; notifies the owner). */
    public function storeComment(
        StoreConsultationCommentRequest $request,
        Tenant $tenant,
        int $finding,
        PostFindingCommentAction $action,
    ): RedirectResponse {
        $this->authorizeAccess($tenant);

        $consultant = $this->user();
        $body = (string) $request->validated('body');

        $tenant->run(function () use ($finding, $consultant, $body, $action): void {
            /** @var Finding $model */
            $model = Finding::query()->findOrFail($finding);

            $action->execute(
                $model,
                FindingCommentAuthorKind::Consultant,
                $consultant->id,
                $consultant->name,
                $body,
                notifyOwner: true,
            );
        });

        return back()->with('success', 'Comment added.');
    }

    /** A consultant leaves an org-level note (writes inside the tenant schema). */
    public function storeNote(
        StoreConsultationNoteRequest $request,
        Tenant $tenant,
        AddConsultationNoteAction $action,
    ): RedirectResponse {
        $this->authorizeAccess($tenant);

        $consultant = $this->user();
        $validated = $request->validated();
        $managementSystemId = isset($validated['management_system_id']) ? (int) $validated['management_system_id'] : null;

        $tenant->run(fn () => $action->execute(
            $consultant->id,
            $consultant->name,
            (string) $validated['title'],
            (string) $validated['body'],
            $managementSystemId,
        ));

        return back()->with('success', 'Consultation note added.');
    }

    private function user(): PlatformUser
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('platform')->user();

        return $user;
    }

    /** A super admin may consult any org; a consultant only their assigned ones (R2). */
    private function authorizeAccess(Tenant $tenant): void
    {
        $user = $this->user();

        if ($user->isSuperAdmin()) {
            return;
        }

        abort_unless($user->assignedTenants()->whereKey($tenant->getKey())->exists(), 403);
    }
}
