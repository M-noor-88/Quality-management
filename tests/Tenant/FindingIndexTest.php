<?php

declare(strict_types=1);

use App\Modules\Findings\Enums\FindingStatus;
use Illuminate\Support\Carbon;
use Tests\Support\FindingsBuilder;

/*
| The findings index: the overdue KPI is derived (never stored), the KPI counts are correct, and the
| list is department-scoped for non-admins.
*/

it('derives the overdue flag and never stores it', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->tenant->run(function () use ($admin): void {
        $finding = FindingsBuilder::open($admin);

        $finding->update(['due_date' => Carbon::today()->subDay()]);
        expect($finding->refresh()->isOverdue())->toBeTrue();

        // A closed finding is never overdue, even past its due date.
        $finding->update(['status' => FindingStatus::Closed]);
        expect($finding->refresh()->isOverdue())->toBeFalse();
    });
});

it('counts overdue findings in the index KPIs', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $this->tenant->run(function () use ($admin): void {
        $overdue = FindingsBuilder::open($admin, ['title' => 'Overdue', 'msCode' => 'ISO 9001', 'deptCode' => 'QA']);
        $overdue->update(['due_date' => Carbon::today()->subDays(5)]);
        FindingsBuilder::open($admin, ['title' => 'On time', 'msCode' => 'ISO 27001', 'deptCode' => 'OPS']);
    });

    $this->actingAsTenant($admin)
        ->get('http://acme.localhost/findings')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Findings/Index')
            ->where('kpis.total', 2)
            ->where('kpis.open', 2)
            ->where('kpis.overdue', 1));
});

it('scopes the index to the user\'s departments', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $deptA = (int) $this->tenant->run(function () use ($admin): int {
        $a = FindingsBuilder::open($admin, ['title' => 'In A', 'msCode' => 'ISO 9001', 'deptCode' => 'QA']);
        FindingsBuilder::open($admin, ['title' => 'In B', 'msCode' => 'ISO 27001', 'deptCode' => 'OPS']);

        return $a->department_id;
    });
    $viewer = $this->makeUser('viewer', [$deptA], 'viewer@acme.test');

    $this->actingAsTenant($viewer)
        ->get('http://acme.localhost/findings')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Findings/Index')->where('kpis.total', 1));
});
