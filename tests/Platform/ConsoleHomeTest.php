<?php

declare(strict_types=1);

use App\Modules\Tenancy\Enums\TenantStatus;
use App\Modules\Tenancy\Models\Lead;
use App\Modules\Tenancy\Models\PlatformMetric;
use App\Modules\Tenancy\Support\ConsoleNavCounts;
use App\Modules\Tenancy\Support\PlatformAnalyticsData;
use Illuminate\Support\Facades\DB;

/*
| The Console home as a control plane: trend cards that only claim a trend they can measure, a work
| queue of real actionable counts, and the onboarding pipeline. Every figure here is derived from
| the existing hourly rollup — these tests pin the derivations, not the rendering.
*/

/** Write a daily snapshot for a tenant, `$daysAgo` days back. */
function snapshot(string $tenantId, int $daysAgo, array $values = []): void
{
    DB::table('platform_metrics_history')->insert([
        'tenant_id' => $tenantId,
        'captured_on' => now()->subDays($daysAgo)->toDateString(),
        'users_count' => 0,
        'dashboards_count' => 0,
        'findings_open' => 0,
        'findings_closed' => 0,
        'findings_overdue' => 0,
        'setup_completed' => false,
        ...$values,
    ]);
}

// ── Trend cards: the honesty rule ────────────────────────────────────────────────────────────

it('reports no series for a card the history cannot support', function () {
    $tenant = $this->provision('Acme', 'acme');
    PlatformMetric::query()->create(['tenant_id' => $tenant->id, 'findings_open' => 9]);

    // One snapshot is a point, not a trend.
    snapshot($tenant->id, 0, ['findings_open' => 9]);

    $cards = PlatformAnalyticsData::forUser($this->superAdmin())['cards'];

    expect($cards['openFindings']['value'])->toBe(9);
    expect($cards['openFindings']['series'])->toBe([]);
    expect($cards['openFindings']['deltaAbs'])->toBeNull();
    expect($cards['openFindings']['deltaPct'])->toBeNull();
    expect($cards['openFindings']['spanDays'])->toBeNull();
});

it('measures the delta from the oldest snapshot to the live figure', function () {
    $tenant = $this->provision('Acme', 'acme');
    PlatformMetric::query()->create(['tenant_id' => $tenant->id, 'findings_open' => 4]);

    snapshot($tenant->id, 6, ['findings_open' => 8]);
    snapshot($tenant->id, 3, ['findings_open' => 6]);
    snapshot($tenant->id, 0, ['findings_open' => 4]);

    $card = PlatformAnalyticsData::forUser($this->superAdmin())['cards']['openFindings'];

    expect($card['series'])->toBe([8.0, 6.0, 4.0]);
    // Against the OLDEST point (8), not the newest snapshot — the headline and the delta must
    // describe the same instant, and the rollup may not have run yet today.
    expect($card['deltaAbs'])->toBe(-4.0);
    expect($card['deltaPct'])->toBe(-50.0);
    // The real span measured, not the 30 days the window asked for.
    expect($card['spanDays'])->toBe(6);
});

it('tells the client which direction is good for each figure', function () {
    $tenant = $this->provision('Acme', 'acme');
    PlatformMetric::query()->create(['tenant_id' => $tenant->id]);

    $cards = PlatformAnalyticsData::forUser($this->superAdmin())['cards'];

    expect($cards['organizations']['polarity'])->toBe('higher-is-better');
    expect($cards['setupRate']['polarity'])->toBe('higher-is-better');
    expect($cards['openFindings']['polarity'])->toBe('lower-is-better');
    expect($cards['overdueFindings']['polarity'])->toBe('lower-is-better');
});

it('charts organization count from created_at, so it works with no history at all', function () {
    $this->provision('Acme', 'acme');

    $card = PlatformAnalyticsData::forUser($this->superAdmin())['cards']['organizations'];

    expect($card['value'])->toBe(1);
    expect($card['series'])->not->toBe([]);
    expect(end($card['series']))->toBe(1.0);
});

// ── Work queue ───────────────────────────────────────────────────────────────────────────────

it('drops queue entries that are at zero', function () {
    $tenant = $this->provision('Acme', 'acme');
    PlatformMetric::query()->create([
        'tenant_id' => $tenant->id, 'users_count' => 3, 'setup_completed' => true,
    ]);
    $tenant->consultants()->attach($this->consultant()->id);

    $queue = PlatformAnalyticsData::forUser($this->superAdmin())['queue'];

    // A clear portfolio produces an empty queue, not a strip of zeroes.
    expect($queue)->toBe([]);
});

it('flags a client that has been onboarding too long', function () {
    $tenant = $this->provision('Acme', 'acme');
    $tenant->forceFill(['created_at' => now()->subDays(21)])->save();
    PlatformMetric::query()->create([
        'tenant_id' => $tenant->id, 'users_count' => 2, 'setup_completed' => false,
    ]);
    $tenant->consultants()->attach($this->consultant()->id);

    $queue = collect(PlatformAnalyticsData::forUser($this->superAdmin())['queue'])->keyBy('key');

    expect($queue->has('stalled'))->toBeTrue();
    expect($queue['stalled']['count'])->toBe(1);
    expect($queue['stalled']['href'])->toBe('/onboarding');
    // Two days in is "in progress", not "stalled" — only the threshold entry appears.
    expect($queue->has('awaiting_admin'))->toBeFalse();
});

it('counts uncovered clients for a super admin only', function () {
    $tenant = $this->provision('Acme', 'acme');
    PlatformMetric::query()->create([
        'tenant_id' => $tenant->id, 'users_count' => 2, 'setup_completed' => true,
    ]);

    $consultant = $this->consultant();
    $consultant->assignedTenants()->attach($tenant->id);

    $adminQueue = collect(PlatformAnalyticsData::forUser($this->superAdmin())['queue'])->keyBy('key');
    $consultantQueue = collect(PlatformAnalyticsData::forUser($consultant)['queue'])->keyBy('key');

    // The super admin sees Acme is covered, so nothing is flagged either way here — but a
    // consultant's scope is covered *by definition*, so the entry can never apply to them.
    expect($adminQueue->has('uncovered'))->toBeFalse();
    expect($consultantQueue->has('uncovered'))->toBeFalse();
});

it('surfaces a client nobody is assigned to advise', function () {
    $tenant = $this->provision('Acme', 'acme');
    PlatformMetric::query()->create([
        'tenant_id' => $tenant->id, 'users_count' => 2, 'setup_completed' => true,
    ]);

    $queue = collect(PlatformAnalyticsData::forUser($this->superAdmin())['queue'])->keyBy('key');

    expect($queue['uncovered']['count'])->toBe(1);
});

it('puts new enquiries in the super admin queue only', function () {
    $tenant = $this->provision('Acme', 'acme');
    PlatformMetric::query()->create([
        'tenant_id' => $tenant->id, 'users_count' => 1, 'setup_completed' => true,
    ]);

    $consultant = $this->consultant();
    $consultant->assignedTenants()->attach($tenant->id);

    Lead::query()->create(['name' => 'A Prospect', 'email' => 'p@x.test', 'message' => 'Hello']);

    $adminQueue = collect(PlatformAnalyticsData::forUser($this->superAdmin())['queue'])->keyBy('key');
    $consultantQueue = collect(PlatformAnalyticsData::forUser($consultant)['queue'])->keyBy('key');

    expect($adminQueue['leads']['count'])->toBe(1);
    expect($consultantQueue->has('leads'))->toBeFalse();
});

// ── Health rows ──────────────────────────────────────────────────────────────────────────────

it('carries the coverage and overdue detail the triage list needs', function () {
    $covered = $this->provision('Acme', 'acme');
    $uncovered = $this->provision('Globex', 'globex');

    PlatformMetric::query()->create([
        'tenant_id' => $covered->id, 'users_count' => 5, 'findings_open' => 3,
        'findings_overdue' => 2, 'closure_rate' => 25, 'setup_completed' => true,
        'standards_in_use' => ['ISO 9001'],
    ]);
    PlatformMetric::query()->create(['tenant_id' => $uncovered->id, 'users_count' => 1]);

    $covered->consultants()->attach($this->consultant()->id);

    $health = collect(PlatformAnalyticsData::forUser($this->superAdmin())['health'])->keyBy('slug');

    expect($health['acme']['consultants'])->toBe(['Consultant']);
    expect($health['acme']['overdueFindings'])->toBe(2);
    expect($health['acme']['closureRate'])->toBe(25.0);
    expect($health['acme']['standards'])->toBe(['ISO 9001']);
    expect($health['globex']['consultants'])->toBe([]);
});

it('returns an empty sparkline rather than a single meaningless point', function () {
    $tenant = $this->provision('Acme', 'acme');
    PlatformMetric::query()->create(['tenant_id' => $tenant->id, 'users_count' => 4]);
    snapshot($tenant->id, 0, ['users_count' => 4]);

    $health = PlatformAnalyticsData::forUser($this->superAdmin())['health'];

    expect($health[0]['sparkline'])->toBe([]);
});

// ── Onboarding summary + coverage (Console home panels) ──────────────────────────────────────

it('summarises the onboarding stages and the worst wait', function () {
    $stalled = $this->provision('Stalled', 'stalled');
    $fresh = $this->provision('Fresh', 'fresh');
    $done = $this->provision('Done', 'done');

    $stalled->forceFill(['created_at' => now()->subDays(23)])->save();

    PlatformMetric::query()->create(['tenant_id' => $stalled->id, 'users_count' => 2]);
    PlatformMetric::query()->create(['tenant_id' => $fresh->id, 'users_count' => 0]);
    PlatformMetric::query()->create([
        'tenant_id' => $done->id, 'users_count' => 4, 'setup_completed' => true,
    ]);

    $summary = PlatformAnalyticsData::forUser($this->superAdmin())['onboarding'];

    expect($summary['stages'])->toBe([
        'provisioning' => 0,
        'awaiting_admin' => 1,
        'building' => 1,
        'live' => 1,
    ]);
    expect($summary['stalled'])->toBe(1);
    // Not "how many are stuck" but "how long the worst one has waited" — the number that
    // decides whether anyone picks up the phone today.
    expect($summary['oldestStalledDays'])->toBe(23);
});

it('reports no worst wait when nothing is stalled', function () {
    $tenant = $this->provision('Fresh', 'fresh');
    PlatformMetric::query()->create(['tenant_id' => $tenant->id, 'users_count' => 2]);

    $summary = PlatformAnalyticsData::forUser($this->superAdmin())['onboarding'];

    expect($summary['stalled'])->toBe(0);
    expect($summary['oldestStalledDays'])->toBeNull();
});

it('lists a consultant carrying nobody, which assignments alone cannot show', function () {
    $tenant = $this->provision('Acme', 'acme');
    PlatformMetric::query()->create(['tenant_id' => $tenant->id, 'findings_open' => 5]);

    $busy = $this->consultant();
    $idle = $this->consultant(['name' => 'Idle One', 'email' => 'idle@qms.test']);
    $tenant->consultants()->attach($busy->id);

    $coverage = PlatformAnalyticsData::forUser($this->superAdmin())['coverage'];

    $rows = collect($coverage['consultants'])->keyBy('name');
    expect($rows['Consultant']['clients'])->toBe(1);
    expect($rows['Consultant']['openFindings'])->toBe(5);
    // The whole point: a consultant with zero assignments cannot appear in a list built from
    // the assignment pivot, and an idle consultant is exactly what the panel is for.
    expect($rows['Idle One']['clients'])->toBe(0);
    expect($idle->id)->not->toBeNull();
    expect($coverage['busiest'])->toBe(1);
});

it('counts clients nobody is assigned to', function () {
    $covered = $this->provision('Covered', 'covered');
    $this->provision('Alone', 'alone');
    PlatformMetric::query()->create(['tenant_id' => $covered->id]);

    $covered->consultants()->attach($this->consultant()->id);

    $coverage = PlatformAnalyticsData::forUser($this->superAdmin())['coverage'];

    expect($coverage['unassignedClients'])->toBe(1);
});

it('withholds coverage from a consultant', function () {
    $tenant = $this->provision('Acme', 'acme');
    PlatformMetric::query()->create(['tenant_id' => $tenant->id]);

    $consultant = $this->consultant();
    $consultant->assignedTenants()->attach($tenant->id);

    // Another consultant's workload is not a consultant's business.
    expect(PlatformAnalyticsData::forUser($consultant)['coverage'])->toBeNull();
    expect(PlatformAnalyticsData::forUser($this->superAdmin())['coverage'])->not->toBeNull();
});

// ── Onboarding pipeline ──────────────────────────────────────────────────────────────────────

it('places each client on the stage its recorded state implies', function () {
    $provisioning = $this->provision('NoRollup', 'norollup');
    $awaiting = $this->provision('NoUsers', 'nousers');
    $building = $this->provision('MidSetup', 'midsetup');
    $live = $this->provision('Done', 'done');

    // `provisioning` deliberately gets no metrics row — the job has never seen it.
    PlatformMetric::query()->create(['tenant_id' => $awaiting->id, 'users_count' => 0]);
    PlatformMetric::query()->create(['tenant_id' => $building->id, 'users_count' => 3]);
    PlatformMetric::query()->create([
        'tenant_id' => $live->id, 'users_count' => 6, 'setup_completed' => true,
    ]);

    $rows = collect(PlatformAnalyticsData::pipeline($this->superAdmin())['rows'])->keyBy('slug');

    expect($rows['norollup']['stage'])->toBe('provisioning');
    expect($rows['nousers']['stage'])->toBe('awaiting_admin');
    expect($rows['midsetup']['stage'])->toBe('building');
    expect($rows['done']['stage'])->toBe('live');
});

it('marks a client stalled once it passes the threshold without going live', function () {
    $old = $this->provision('Stalled', 'stalled');
    $fresh = $this->provision('Fresh', 'fresh');
    $oldButLive = $this->provision('OldLive', 'oldlive');

    $old->forceFill(['created_at' => now()->subDays(30)])->save();
    $oldButLive->forceFill(['created_at' => now()->subDays(30)])->save();

    PlatformMetric::query()->create(['tenant_id' => $old->id, 'users_count' => 2]);
    PlatformMetric::query()->create(['tenant_id' => $fresh->id, 'users_count' => 2]);
    PlatformMetric::query()->create([
        'tenant_id' => $oldButLive->id, 'users_count' => 2, 'setup_completed' => true,
    ]);

    $rows = collect(PlatformAnalyticsData::pipeline($this->superAdmin())['rows'])->keyBy('slug');

    expect($rows['stalled']['stalled'])->toBeTrue();
    expect($rows['stalled']['daysSinceOnboarding'])->toBe(30);
    expect($rows['fresh']['stalled'])->toBeFalse();
    // A client that took a month but got there is not stalled — it is done.
    expect($rows['oldlive']['stalled'])->toBeFalse();
});

it('keeps archived clients off the pipeline', function () {
    $archived = $this->provision('Gone', 'gone');
    $archived->update(['status' => TenantStatus::Archived]);
    PlatformMetric::query()->create(['tenant_id' => $archived->id]);

    $rows = PlatformAnalyticsData::pipeline($this->superAdmin())['rows'];

    expect($rows)->toBe([]);
});

it('scopes the pipeline to a consultant\'s assigned orgs (R2)', function () {
    $mine = $this->provision('Mine', 'mine');
    $theirs = $this->provision('Theirs', 'theirs');
    PlatformMetric::query()->create(['tenant_id' => $mine->id]);
    PlatformMetric::query()->create(['tenant_id' => $theirs->id]);

    $consultant = $this->consultant();
    $consultant->assignedTenants()->attach($mine->id);

    $rows = PlatformAnalyticsData::pipeline($consultant)['rows'];

    expect($rows)->toHaveCount(1);
    expect($rows[0]['slug'])->toBe('mine');
});

it('renders the onboarding page', function () {
    $tenant = $this->provision('Acme', 'acme');
    PlatformMetric::query()->create(['tenant_id' => $tenant->id, 'users_count' => 2]);

    $this->actingAsPlatform($this->superAdmin())
        ->get('http://localhost/onboarding')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Platform/Onboarding/Index')
            ->has('pipeline.rows', 1)
            ->where('pipeline.rows.0.stage', 'building')
            ->where('pipeline.stalledAfterDays', PlatformAnalyticsData::STALLED_AFTER_DAYS));
});

// ── Rail tallies ─────────────────────────────────────────────────────────────────────────────

it('counts a tenant with no rollup row as still onboarding', function () {
    $seen = $this->provision('Seen', 'seen');
    $this->provision('Unseen', 'unseen');
    PlatformMetric::query()->create(['tenant_id' => $seen->id, 'setup_completed' => true]);

    $counts = ConsoleNavCounts::forUser($this->superAdmin());

    expect($counts['organizations'])->toBe(2);
    // Unseen has no metrics row at all, so the LEFT JOIN must still place it in onboarding.
    expect($counts['onboarding'])->toBe(1);
});

it('scopes the rail tallies to a consultant\'s portfolio (R2)', function () {
    $mine = $this->provision('Mine', 'mine');
    $this->provision('Theirs', 'theirs');
    PlatformMetric::query()->create(['tenant_id' => $mine->id]);

    $consultant = $this->consultant();
    $consultant->assignedTenants()->attach($mine->id);

    Lead::query()->create(['name' => 'P', 'email' => 'p@x.test', 'message' => 'Hi']);

    $counts = ConsoleNavCounts::forUser($consultant);

    expect($counts['organizations'])->toBe(1);
    expect($counts['consultation'])->toBe(1);
    // Leads are a super-admin inbox; a consultant must never see a count for a page they
    // cannot open.
    expect($counts['leads'])->toBe(0);
});
