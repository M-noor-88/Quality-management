<?php

declare(strict_types=1);

use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Models\Role;
use App\Modules\Findings\Enums\FindingStatus;
use App\Modules\Tenancy\Jobs\RefreshPlatformMetricsJob;
use App\Modules\Tenancy\Models\PlatformMetric;
use App\Modules\Tenancy\Support\PlatformAnalyticsData;
use Illuminate\Support\Facades\DB;
use Tests\Support\FindingsBuilder;

/*
| Sprint 15 — the curated platform portfolio dashboard. RefreshPlatformMetricsJob now also collects
| findings rollups and writes a daily history snapshot (idempotent); PlatformAnalyticsData aggregates
| the portfolio (KPIs/trends/distributions/health), scoped to the staff member (super admin = all,
| consultant = assigned orgs only — R2).
*/

it('collects findings rollups and writes a daily history snapshot', function () {
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    $tenant->run(function (): void {
        $roleId = (int) Role::query()->where('slug', 'auditor')->value('id');
        $user = app(CreateUserAction::class)->execute('Auditor', 'aud@acme.test', 'password', $roleId, []);
        FindingsBuilder::open($user, ['deptCode' => 'QA', 'msCode' => 'ISO 9001']);
        $closed = FindingsBuilder::open($user, ['deptCode' => 'OPS', 'msCode' => 'ISO 27001']);
        $closed->update(['status' => FindingStatus::Closed, 'closed_at' => now()]);
    });

    RefreshPlatformMetricsJob::dispatchSync();

    $metric = DB::table('platform_metrics')->where('tenant_id', $tenant->id)->first();
    expect((int) $metric->findings_open)->toBe(1);
    expect((int) $metric->findings_closed)->toBe(1);
    expect((float) $metric->closure_rate)->toBe(50.0);

    $history = DB::table('platform_metrics_history')->where('tenant_id', $tenant->id)->get();
    expect($history)->toHaveCount(1);
    expect((int) $history->first()->findings_open)->toBe(1);
    expect((int) $history->first()->findings_closed)->toBe(1);
});

it('writes one history row per tenant per day (idempotent)', function () {
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    RefreshPlatformMetricsJob::dispatchSync();
    RefreshPlatformMetricsJob::dispatchSync();

    $count = DB::table('platform_metrics_history')
        ->where('tenant_id', $tenant->id)
        ->where('captured_on', now()->toDateString())
        ->count();

    expect($count)->toBe(1);
});

it('aggregates the whole portfolio for a super admin', function () {
    $a = $this->provision('Acme', 'acme');
    $b = $this->provision('Globex', 'globex');

    PlatformMetric::query()->create([
        'tenant_id' => $a->id, 'users_count' => 5, 'findings_open' => 3, 'findings_closed' => 1,
        'findings_overdue' => 2, 'closure_rate' => 25, 'setup_completed' => true, 'standards_in_use' => ['ISO 9001'],
    ]);
    PlatformMetric::query()->create([
        'tenant_id' => $b->id, 'users_count' => 2, 'findings_open' => 1, 'findings_closed' => 3,
        'findings_overdue' => 0, 'closure_rate' => 75, 'setup_completed' => false, 'standards_in_use' => ['ISO 27001'],
    ]);

    $data = PlatformAnalyticsData::forUser($this->superAdmin());

    expect($data['kpis']['organizations'])->toBe(2);
    expect($data['kpis']['users'])->toBe(7);
    expect($data['kpis']['openFindings'])->toBe(4);
    expect($data['kpis']['overdueFindings'])->toBe(2);
    expect($data['kpis']['setupCompletionRate'])->toBe(50);
    expect($data['kpis']['avgClosureRate'])->toBe(50.0); // (25 + 75) / 2
    expect($data['kpis']['standardsInUse'])->toBe(2);
    expect($data['health'])->toHaveCount(2);
});

it('scopes the portfolio to a consultant\'s assigned orgs (R2)', function () {
    $a = $this->provision('Acme', 'acme');
    $b = $this->provision('Globex', 'globex');

    PlatformMetric::query()->create(['tenant_id' => $a->id, 'users_count' => 5, 'findings_open' => 3]);
    PlatformMetric::query()->create(['tenant_id' => $b->id, 'users_count' => 2, 'findings_open' => 1]);

    $consultant = $this->consultant();
    $consultant->assignedTenants()->attach($a->id);

    $data = PlatformAnalyticsData::forUser($consultant);

    expect($data['kpis']['organizations'])->toBe(1);
    expect($data['kpis']['users'])->toBe(5);
    expect($data['kpis']['openFindings'])->toBe(3);
    expect($data['health'])->toHaveCount(1);
    expect($data['health'][0]['name'])->toBe('Acme');
});

it('omits time-series trends until history exists', function () {
    $this->provision('Acme', 'acme');

    $data = PlatformAnalyticsData::forUser($this->superAdmin());

    expect($data['trends']['orgGrowth'])->not->toBeNull(); // derived from created_at — always present
    expect($data['trends']['users'])->toBeNull();
    expect($data['trends']['findings'])->toBeNull();
});

it('renders the platform dashboard with the analytics payload', function () {
    $this->provision('Acme', 'acme');

    $this->actingAsPlatform($this->superAdmin())
        ->get('http://localhost/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Platform/Dashboard')
            ->where('analytics.kpis.organizations', 1)
            ->has('analytics.health')
            ->has('analytics.trends.orgGrowth'));
});
