<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Models\Role;
use App\Modules\Analytics\Enums\ChartType;
use App\Modules\Analytics\Enums\ScopeType;
use App\Modules\Analytics\Services\DashboardResolver;
use App\Modules\Findings\Enums\FindingStatus;
use Illuminate\Support\Carbon;
use Tests\Support\AnalyticsBuilder;
use Tests\Support\FindingsBuilder;

/*
| Sprint 14 — the org executive home (/dashboard). A curated, department-scoped overview (operational
| findings KPIs + a personal "your focus" band + compliance charts) plus a pinnable widget strip that
| reuses the Analytics dashboard engine on a singleton `home` scope. Analytics blocks are gated by
| view_dashboard; KPIs cross tenants are isolated (AC-5).
*/

it('shows department-scoped operational KPIs on the home', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->tenant->run(function () use ($admin): void {
        // Overdue (open, past its SLA), on-time open, and a closed finding — across distinct depts.
        $overdue = FindingsBuilder::open($admin, ['title' => 'A', 'msCode' => 'ISO 9001', 'deptCode' => 'QA']);
        $overdue->update(['due_date' => Carbon::today()->subDays(3)]);
        FindingsBuilder::open($admin, ['title' => 'B', 'msCode' => 'ISO 27001', 'deptCode' => 'OPS']);
        $closed = FindingsBuilder::open($admin, ['title' => 'C', 'msCode' => 'ISO 14001', 'deptCode' => 'ENV']);
        $closed->update(['status' => FindingStatus::Closed, 'closed_at' => Carbon::now()]);
    });

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Tenant/Dashboard')
            ->where('overview.kpis.openFindings', 2)
            ->where('overview.kpis.overdueFindings', 1)
            ->where('overview.kpis.closedFindings', 1)
            ->where('overview.kpis.closureRate', 33.3));
});

it('scopes the home KPIs to the viewer\'s departments (AC-6)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $deptA = (int) $this->tenant->run(function () use ($admin): int {
        $a = FindingsBuilder::open($admin, ['title' => 'In A', 'msCode' => 'ISO 9001', 'deptCode' => 'QA']);
        FindingsBuilder::open($admin, ['title' => 'In B', 'msCode' => 'ISO 27001', 'deptCode' => 'OPS']);

        return $a->department_id;
    });
    $viewer = $this->makeUser('viewer', [$deptA], 'viewer@acme.test');

    $this->actingAsTenant($viewer)
        ->get('http://acme.localhost/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Tenant/Dashboard')
            ->where('overview.kpis.openFindings', 1));
});

it('includes the open-by-severity breakdown for dashboard viewers', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => FindingsBuilder::open($admin));

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('overview.severity.type', 'pie')
            ->count('overview.severity.labels', 1)
            ->count('overview.severity.values', 1));
});

it('does not compute the trend, per-standard split or audit feed for the home', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => FindingsBuilder::open($admin));

    // The home renders none of these, so it must not pay for them either. They stay on the
    // consultant's whole-org view (`forOrganization`), which is covered in ConsultationTest.
    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->missing('overview.trend')
            ->missing('overview.byStandard')
            ->missing('overview.feed'));
});

it('surfaces the viewer\'s personal focus counts', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => FindingsBuilder::open($admin)); // owned by the admin

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('overview.focus.myOpenFindings', 1));
});

it('hides the analytics blocks + pinned strip from users without view_dashboard', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $deptA = (int) $this->tenant->run(function () use ($admin): int {
        return FindingsBuilder::open($admin, ['deptCode' => 'QA'])->department_id;
    });
    $contributor = $this->makeUser('contributor', [$deptA], 'contrib@acme.test');

    $this->actingAsTenant($contributor)
        ->get('http://acme.localhost/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Tenant/Dashboard')
            ->where('overview.canViewAnalytics', false)
            ->where('overview.severity', null)
            ->where('pinned', null)
            ->where('overview.kpis.openFindings', 1)); // KPIs still shown, scoped to their dept
});

it('resolves a single home dashboard (partial-unique)', function () {
    [$first, $second] = $this->tenant->run(function (): array {
        $resolver = app(DashboardResolver::class);

        return [
            $resolver->resolve(ScopeType::Home, null)->id,
            $resolver->resolve(ScopeType::Home, null)->id,
        ];
    });

    expect($first)->toBe($second);
});

it('pins an existing widget onto the home dashboard (reusing the dashboard engine)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    [$homeId, $widgetId] = $this->tenant->run(function () use ($admin): array {
        $a = AnalyticsBuilder::numericActivity();
        $widget = AnalyticsBuilder::widget([
            'name' => 'Closed KPI', 'chart_type' => ChartType::Kpi,
            'source_field_id' => $a['closed']->id, 'created_by' => $admin->id,
        ]);
        $home = app(DashboardResolver::class)->resolve(ScopeType::Home, null);

        return [$home->id, $widget->id];
    });

    $this->actingAsTenant($admin)
        ->post("http://acme.localhost/dashboards/{$homeId}/widgets", ['widget_id' => $widgetId])
        ->assertRedirect()->assertSessionHasNoErrors();

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('pinned.id', $homeId)
            ->count('pinned.placements', 1)
            ->where('pinned.placements.0.widgetId', $widgetId));
});

it('isolates home metrics across tenants (AC-5)', function () {
    $globex = $this->provision('Globex', 'globex');
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    // A finding that lives only in the globex schema.
    $globex->run(function (): void {
        $roleId = (int) Role::query()->where('slug', 'auditor')->value('id');
        $user = app(CreateUserAction::class)->execute('GX Auditor', 'gx@globex.test', 'password', $roleId, []);
        FindingsBuilder::open($user, ['deptCode' => 'GX']);
    });

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('overview.kpis.openFindings', 0));
});

it('states the size of the quality system on the home', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => AnalyticsBuilder::numericActivity());

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->count('overview.structure.standards', 1)
            ->where('overview.structure.departments', 1)
            ->where('overview.structure.processes', 1)
            ->where('overview.structure.activities', 1)
            ->where('overview.structure.users', 1));
});

it('scopes the structure counts to the viewer\'s departments (AC-6)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $deptA = (int) $this->tenant->run(function () use ($admin): int {
        // Two departments, one activity each — a manager scoped to A must not count B's.
        $a = FindingsBuilder::open($admin, ['title' => 'In A', 'msCode' => 'ISO 9001', 'deptCode' => 'QA']);
        FindingsBuilder::open($admin, ['title' => 'In B', 'msCode' => 'ISO 27001', 'deptCode' => 'OPS']);

        return $a->department_id;
    });
    $viewer = $this->makeUser('viewer', [$deptA], 'viewer@acme.test');

    $this->actingAsTenant($viewer)
        ->get('http://acme.localhost/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('overview.structure.departments', 1)
            ->where('overview.structure.users', 1)); // only the viewer is attached to dept A
});
