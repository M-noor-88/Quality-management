<?php

declare(strict_types=1);

namespace App\Modules\Findings\Http\Controllers;

use App\Modules\Access\Models\Department;
use App\Modules\Access\Models\User;
use App\Modules\Access\Services\RbacGate;
use App\Modules\Evidence\Models\EvidenceFile;
use App\Modules\Findings\Actions\ApproveAndCloseAction;
use App\Modules\Findings\Actions\CreateFindingAction;
use App\Modules\Findings\Actions\PostFindingCommentAction;
use App\Modules\Findings\Actions\ReopenFindingAction;
use App\Modules\Findings\Enums\FindingCommentAuthorKind;
use App\Modules\Findings\Enums\FindingSeverity;
use App\Modules\Findings\Exceptions\EvidenceRequiredToClose;
use App\Modules\Findings\Exceptions\IllegalFindingTransition;
use App\Modules\Findings\Http\Requests\StoreFindingCommentRequest;
use App\Modules\Findings\Http\Requests\StoreFindingRequest;
use App\Modules\Findings\Models\Finding;
use App\Modules\Findings\Support\FindingData;
use App\Modules\Structure\Models\ManagementSystem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Findings — the ISO closed loop (raise → correct → verify → close). The list is department-scoped
 * (a non-admin sees only their departments' findings); the detail page drives the workflow. Raising
 * needs `add` in the chosen department; the single-approver close + reopen need `close` (Auditors
 * lack it — R16). Workflow actions map engine exceptions to redirect-back errors so an illegal
 * transition or a missing-evidence close (R17) never 500s.
 */
final class FindingController
{
    public function __construct(private readonly RbacGate $gate) {}

    public function index(Request $request): InertiaResponse
    {
        $user = $request->user();

        $query = Finding::query()
            ->with(['managementSystem', 'department', 'owner'])
            ->orderByDesc('created_at');

        if (! $user->isAdmin()) {
            $query->whereIn('department_id', $user->departmentIds() ?: [0]);
        }

        return Inertia::render('Findings/Index', FindingData::forIndex($query->get()));
    }

    public function create(Request $request): InertiaResponse
    {
        return Inertia::render('Findings/Create', $this->formOptions($request->user()));
    }

    public function store(StoreFindingRequest $request, CreateFindingAction $action): RedirectResponse
    {
        $data = $request->validated();
        abort_unless($this->gate->allows($request->user(), 'add', (int) $data['department_id']), 403);

        $finding = $action->execute($data, $request->user());

        return redirect("/findings/{$finding->id}")->with('success', 'Finding raised.');
    }

    public function show(Request $request, Finding $finding): InertiaResponse
    {
        Gate::authorize('view', $finding);

        return Inertia::render('Findings/Show', [
            'finding' => FindingData::detail($finding, $request->user()),
            'users' => $this->users(),
        ]);
    }

    public function storeComment(StoreFindingCommentRequest $request, Finding $finding, PostFindingCommentAction $action): RedirectResponse
    {
        // Replying is a write — `edit` in the finding's department (FindingPolicy::update, R-4).
        Gate::authorize('update', $finding);

        $user = $request->user();
        $action->execute(
            $finding,
            FindingCommentAuthorKind::OrgUser,
            $user->id,
            $user->name,
            (string) $request->validated('body'),
        );

        return back()->with('success', 'Comment posted.');
    }

    public function approveAndClose(Request $request, Finding $finding, ApproveAndCloseAction $action): RedirectResponse
    {
        Gate::authorize('close', $finding);

        try {
            $action->execute($finding, $request->user());
        } catch (IllegalFindingTransition|EvidenceRequiredToClose $e) {
            return back()->withErrors(['workflow' => $e->getMessage()]);
        }

        return back()->with('success', 'Finding approved & closed.');
    }

    public function reopen(Request $request, Finding $finding, ReopenFindingAction $action): RedirectResponse
    {
        Gate::authorize('close', $finding);

        try {
            $action->execute($finding);
        } catch (IllegalFindingTransition $e) {
            return back()->withErrors(['workflow' => $e->getMessage()]);
        }

        return back()->with('success', 'Finding reopened.');
    }

    public function attachEvidence(Request $request, Finding $finding): RedirectResponse
    {
        // Mirror the attach capability server-side (R-4): edit + upload_evidence in the department,
        // and never on a closed finding (a closed record is frozen).
        Gate::authorize('update', $finding);
        abort_unless($this->gate->allows($request->user(), 'upload_evidence', $finding->department_id), 403);
        abort_if($finding->status->isClosed(), 422);

        $validated = $request->validate([
            'evidence_id' => ['required', 'integer', Rule::exists('evidence_files', 'id')],
        ]);

        $evidence = EvidenceFile::query()->findOrFail((int) $validated['evidence_id']);

        // Only an unowned, live file can be attached — the one-owner CHECK forbids re-parenting.
        $isOrphan = $evidence->field_value_id === null
            && $evidence->activity_record_id === null
            && $evidence->finding_id === null
            && $evidence->corrective_action_id === null
            && $evidence->archived_at === null;
        abort_unless($isOrphan, 422);

        $evidence->update(['finding_id' => $finding->id]);

        return back()->with('success', 'Evidence attached.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(User $user): array
    {
        $deptQuery = Department::query()->orderBy('name');
        if (! $user->isAdmin()) {
            $deptQuery->whereIn('id', $user->departmentIds() ?: [0]);
        }

        return [
            'managementSystems' => ManagementSystem::query()
                ->where('status', 'active')->orderBy('name')->get(['id', 'name'])
                ->map(static fn (ManagementSystem $m): array => ['id' => $m->id, 'name' => $m->name])->all(),
            'departments' => $deptQuery->get(['id', 'name'])
                ->map(static fn (Department $d): array => ['id' => $d->id, 'name' => $d->name])->all(),
            'users' => $this->users(),
            'severities' => array_map(
                static fn (FindingSeverity $s): array => ['value' => $s->value, 'label' => $s->label()],
                FindingSeverity::cases(),
            ),
        ];
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function users(): array
    {
        return User::query()->where('status', 'active')->orderBy('name')->get(['id', 'name'])
            ->map(static fn (User $u): array => ['id' => $u->id, 'name' => $u->name])->all();
    }
}
