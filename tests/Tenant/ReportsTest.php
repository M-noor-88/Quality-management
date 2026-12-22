<?php

declare(strict_types=1);

use App\Modules\Findings\Actions\CreateFindingAction;
use App\Modules\Findings\Enums\FindingStatus;
use App\Modules\Findings\Models\Finding;
use Illuminate\Support\Carbon;
use Tests\Support\AnalyticsBuilder;
use Tests\Support\FindingsBuilder;

/*
| Reports & exports (Sprint 18) — the registers query correctly, are department-scoped for non-admins
| (AC-6), narrow with filters, and the catalog is gated by `view_dashboard`.
*/

it('shows the report catalog to a dashboard viewer', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/reports')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Reports/Index')
            ->has('reports', 4));
});

it('forbids the reports catalog without view_dashboard', function () {
    // Contributors have add/edit but not view_dashboard (the register's route gate).
    $contributor = $this->makeUser('contributor', email: 'contrib@acme.test');

    $this->actingAsTenant($contributor)
        ->get('http://acme.localhost/reports')
        ->assertForbidden();
});

it('builds the findings register with all rows for an admin', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->tenant->run(function () use ($admin): void {
        FindingsBuilder::open($admin, ['title' => 'In QA', 'msCode' => 'ISO 9001', 'deptCode' => 'QA']);
        FindingsBuilder::open($admin, ['title' => 'In Ops', 'msCode' => 'ISO 27001', 'deptCode' => 'OPS']);
    });

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/reports/findings_register')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Reports/Show')
            ->where('report.key', 'findings_register')
            ->has('columns')
            ->has('rows', 2));
});

it('department-scopes the findings register for a non-admin (AC-6)', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $deptA = (int) $this->tenant->run(function () use ($admin): int {
        $a = FindingsBuilder::open($admin, ['title' => 'In A', 'msCode' => 'ISO 9001', 'deptCode' => 'QA']);
        FindingsBuilder::open($admin, ['title' => 'In B', 'msCode' => 'ISO 27001', 'deptCode' => 'OPS']);

        return $a->department_id;
    });
    $viewer = $this->makeUser('viewer', [$deptA], 'viewer@acme.test');

    $this->actingAsTenant($viewer)
        ->get('http://acme.localhost/reports/findings_register')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Reports/Show')->has('rows', 1));
});

it('narrows the findings register by status', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(function () use ($admin): void {
        FindingsBuilder::open($admin, ['title' => 'Open one', 'msCode' => 'ISO 9001', 'deptCode' => 'QA']);
        $closed = FindingsBuilder::open($admin, ['title' => 'Closed one', 'msCode' => 'ISO 27001', 'deptCode' => 'OPS']);
        $closed->update(['status' => FindingStatus::Closed, 'closed_at' => Carbon::now()]);
    });

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/reports/findings_register?status=closed')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Reports/Show')->has('rows', 1));
});

it('narrows the findings register by management system', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $msId = (int) $this->tenant->run(function () use ($admin): int {
        $keep = FindingsBuilder::open($admin, ['title' => 'Keep', 'msCode' => 'ISO 9001', 'deptCode' => 'QA']);
        FindingsBuilder::open($admin, ['title' => 'Drop', 'msCode' => 'ISO 27001', 'deptCode' => 'OPS']);

        return $keep->management_system_id;
    });

    $this->actingAsTenant($admin)
        ->get("http://acme.localhost/reports/findings_register?management_system_id={$msId}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Reports/Show')->has('rows', 1));
});

it('builds the CAPA log from corrective actions', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(function () use ($admin): void {
        // pending() adds + implements a corrective action.
        FindingsBuilder::pending($admin, withEvidence: false, overrides: ['title' => 'With CAPA']);
        FindingsBuilder::open($admin, ['title' => 'No CAPA', 'msCode' => 'ISO 27001', 'deptCode' => 'OPS']);
    });

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/reports/capa_log')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Reports/Show')
            ->where('report.key', 'capa_log')
            ->has('rows', 1));
});

it('aggregates compliance by standard with open/closed/overdue + closure rate', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->tenant->run(function () use ($admin): void {
        $scope = FindingsBuilder::scope('ISO 9001', 'QA');
        $make = fn (string $title): Finding => app(CreateFindingAction::class)->execute([
            'title' => $title,
            'severity' => 'major',
            'management_system_id' => $scope['ms'],
            'department_id' => $scope['dept'],
            'owner_id' => $admin->id,
        ], $admin);

        $overdue = $make('Overdue');
        $overdue->update(['due_date' => Carbon::today()->subDays(3)]);            // open + overdue
        $make('On time')->update(['due_date' => Carbon::today()->addDays(10)]);    // open, not overdue
        $make('Closed')->update(['status' => FindingStatus::Closed, 'closed_at' => Carbon::now()]);
    });

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/reports/compliance_by_standard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Reports/Show')
            ->where('report.key', 'compliance_by_standard')
            ->has('rows', 1)
            // [name, standard, open, closed, overdue, closureRate]
            ->where('rows.0.2', 2)
            ->where('rows.0.3', 1)
            ->where('rows.0.4', 1)
            ->where('rows.0.5', 33.3));
});

it('builds the activity records register from report-flagged field values', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->tenant->run(function () use ($admin): void {
        $built = AnalyticsBuilder::numericActivity();
        // Flag one field for reporting; leave the other off (only flagged fields appear).
        $built['closed']->update(['show_in_report' => true]);
        AnalyticsBuilder::record(
            $built['activity']->id,
            $admin->id,
            Carbon::today()->toDateString(),
            [$built['closed']->id => 7, $built['total']->id => 10],
        );
    });

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/reports/activity_records')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Reports/Show')
            ->where('report.key', 'activity_records')
            // one record × one report-flagged field → one row, value 7
            ->has('rows', 1)
            ->where('rows.0.5', '7'));
});

it('404s an unknown report key', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/reports/not_a_report')
        ->assertNotFound();
});

it('rejects a status from a different register', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    // `implemented` is a CAPA status, not a finding status — invalid on the findings register.
    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/reports/findings_register?status=implemented')
        ->assertSessionHasErrors('status');
});

it('exposes the right status options per register', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/reports/findings_register')
        ->assertInertia(fn ($page) => $page->has('filterOptions.statuses', 5)); // 5 finding statuses

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/reports/compliance_by_standard')
        ->assertInertia(fn ($page) => $page->where('filterOptions.statuses', [])); // aggregate — none
});
