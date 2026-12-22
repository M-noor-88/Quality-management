<?php

declare(strict_types=1);

use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Support\CoverageData;
use App\Modules\Tenancy\Support\PlatformAnalyticsData;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/*
| Coverage — is every client actually being served, and can the roster absorb it?
|
| The page turns three central tables into one answer: `consultant_assignments` says who is
| responsible, `platform_audit_logs` says when they last showed up, and `platform_metrics` says
| what the client is carrying. These tests pin the rules that make those three mean something.
*/

/** Assign a consultant to a client, stamping when the assignment was made. */
function assign(PlatformUser $consultant, Tenant $tenant, ?Carbon $at = null): void
{
    DB::table('consultant_assignments')->insert([
        'platform_user_id' => $consultant->id,
        'tenant_id' => $tenant->id,
        'created_at' => ($at ?? Carbon::now()->subYear())->toDateTimeString(),
    ]);
}

/** Record that a staff member opened a client on a given day. */
function visited(PlatformUser $user, Tenant $tenant, Carbon $at, string $action = 'visited_dashboard'): void
{
    DB::table('platform_audit_logs')->insert([
        'platform_user_id' => $user->id,
        'tenant_id' => $tenant->id,
        'action' => $action,
        'properties' => null,
        'created_at' => $at->toDateTimeString(),
    ]);
}

/** Give a client a rollup row so it reads as live (or still onboarding) with some work on it. */
function rollup(Tenant $tenant, bool $setupCompleted = true, int $open = 0, int $overdue = 0): void
{
    DB::table('platform_metrics')->updateOrInsert(
        ['tenant_id' => $tenant->id],
        [
            'setup_completed' => $setupCompleted,
            'findings_open' => $open,
            'findings_overdue' => $overdue,
            'users_count' => 4,
            'standards_in_use' => json_encode(['ISO 9001:2015']),
            'refreshed_at' => Carbon::now()->toDateTimeString(),
        ],
    );
}

it('separates a client with no consultant from one whose consultant has gone quiet', function () {
    $admin = $this->superAdmin();
    $consultant = $this->consultant(['email' => 'tariq@qms.test']);

    $orphan = $this->provision('Orphan Industries', 'orphan');
    $quiet = $this->provision('Quiet Foods', 'quiet');
    $served = $this->provision('Served Logistics', 'served');
    rollup($orphan);
    rollup($quiet);
    rollup($served);

    // Nobody is assigned to the orphan at all.
    assign($consultant, $quiet, Carbon::now()->subMonths(6));
    assign($consultant, $served, Carbon::now()->subMonths(6));

    // The quiet client was last opened well past the 30-day live window; the served one yesterday.
    visited($consultant, $quiet, Carbon::now()->subDays(75));
    visited($consultant, $served, Carbon::now()->subDay());

    $data = CoverageData::forUser($admin);

    expect($data['summary'])->toMatchArray([
        'clients' => 3,
        'covered' => 1,
        'atRisk' => 1,
        'uncovered' => 1,
    ]);

    expect($data['uncovered'])->toHaveCount(1)
        ->and($data['uncovered'][0]['slug'])->toBe('orphan')
        // Nobody assigned means there is no clock to read — not a silence of zero days.
        ->and($data['uncovered'][0]['daysSilent'])->toBeNull();

    expect($data['silent'])->toHaveCount(1)
        ->and($data['silent'][0]['slug'])->toBe('quiet')
        ->and($data['silent'][0]['daysSilent'])->toBe(75)
        ->and($data['silent'][0]['owners'][0]['name'])->toBe($consultant->name);
});

it('holds an onboarding client to the tighter two-week window', function () {
    $admin = $this->superAdmin();
    $consultant = $this->consultant();

    $onboarding = $this->provision('Still Building', 'building');
    $live = $this->provision('Fully Live', 'live');
    rollup($onboarding, setupCompleted: false);
    rollup($live, setupCompleted: true);

    assign($consultant, $onboarding, Carbon::now()->subMonths(3));
    assign($consultant, $live, Carbon::now()->subMonths(3));

    // The same 20-day silence: past the 14-day onboarding bar, inside the 30-day live one.
    visited($consultant, $onboarding, Carbon::now()->subDays(20));
    visited($consultant, $live, Carbon::now()->subDays(20));

    $data = CoverageData::forUser($admin);

    expect(array_column($data['silent'], 'slug'))->toBe(['building']);
    expect($data['thresholds'])->toBe([
        'live' => CoverageData::SILENT_AFTER_DAYS,
        'onboarding' => PlatformAnalyticsData::STALLED_AFTER_DAYS,
    ]);
});

it('does not call a client silent before its consultant has had time to open it', function () {
    $admin = $this->superAdmin();
    $consultant = $this->consultant();

    $justHandedOver = $this->provision('Fresh Start', 'fresh');
    rollup($justHandedOver);

    // Assigned three days ago and never opened: nobody is late yet.
    assign($consultant, $justHandedOver, Carbon::now()->subDays(3));

    $data = CoverageData::forUser($admin);

    expect($data['summary']['atRisk'])->toBe(0)
        ->and($data['summary']['covered'])->toBe(1);
});

it('does not let a second consultant reset a long-neglected client', function () {
    $admin = $this->superAdmin();
    $first = $this->consultant(['email' => 'first@qms.test']);
    $second = $this->consultant(['email' => 'second@qms.test', 'name' => 'Second']);

    $neglected = $this->provision('Long Neglected', 'neglected');
    rollup($neglected);

    // Nobody has ever opened it. The original assignment is a year old; the second is yesterday.
    assign($first, $neglected, Carbon::now()->subYear());
    assign($second, $neglected, Carbon::now()->subDay());

    $data = CoverageData::forUser($admin);

    expect($data['summary']['atRisk'])->toBe(1)
        ->and($data['silent'][0]['daysSilent'])->toBeGreaterThan(300);
});

it('ignores a super admin looking in — only the assigned consultant counts as service', function () {
    $admin = $this->superAdmin();
    $consultant = $this->consultant();

    $tenant = $this->provision('Spot Checked', 'spotcheck');
    rollup($tenant);
    assign($consultant, $tenant, Carbon::now()->subMonths(6));

    // The consultant has been absent for two months; the super admin looked in yesterday.
    visited($consultant, $tenant, Carbon::now()->subDays(60));
    visited($admin, $tenant, Carbon::now()->subDay());

    $data = CoverageData::forUser($admin);

    expect($data['summary']['atRisk'])->toBe(1)
        ->and($data['silent'][0]['daysSilent'])->toBe(60);
});

it('counts a consultation entry as contact, not just a dashboard visit', function () {
    $admin = $this->superAdmin();
    $consultant = $this->consultant();

    $tenant = $this->provision('Consulted Co', 'consulted');
    rollup($tenant);
    assign($consultant, $tenant, Carbon::now()->subMonths(6));

    visited($consultant, $tenant, Carbon::now()->subDays(2), 'opened_consultation');

    expect(CoverageData::forUser($admin)['summary']['atRisk'])->toBe(0);
});

it('keeps an idle consultant on the roster and reports the spare capacity', function () {
    $admin = $this->superAdmin();
    $busy = $this->consultant(['email' => 'busy@qms.test', 'name' => 'Busy']);
    $this->consultant(['email' => 'idle@qms.test', 'name' => 'Idle']);

    $tenant = $this->provision('Acme Manufacturing', 'acme');
    rollup($tenant, open: 12, overdue: 3);
    assign($busy, $tenant, Carbon::now()->subMonths(2));
    visited($busy, $tenant, Carbon::now()->subDay());

    $data = CoverageData::forUser($admin);

    expect($data['summary']['consultants'])->toBe(2)
        ->and($data['summary']['idle'])->toBe(1);

    // Busiest first — an idle consultant sorts to the bottom where the "available" read is.
    expect($data['roster'][0])->toMatchArray([
        'name' => 'Busy',
        'clients' => 1,
        'live' => 1,
        'onboarding' => 0,
        'openFindings' => 12,
        'overdueFindings' => 3,
        'silentClients' => 0,
    ]);

    expect($data['roster'][1])->toMatchArray(['name' => 'Idle', 'clients' => 0])
        // No clients means no untouched client — not "opened everything today".
        ->and($data['roster'][1]['oldestSilentDays'])->toBeNull();

    // The load bar is drawn from findings carried, and an idle seat reads as available.
    expect($data['load'][1]['meta'])->toBe('available');
});

it('flags a standard the whole portfolio depends on one consultant for', function () {
    $admin = $this->superAdmin();
    $solo = $this->consultant(['email' => 'solo@qms.test']);

    $first = $this->provision('Safety One', 'safety-one');
    $second = $this->provision('Safety Two', 'safety-two');

    foreach ([$first, $second] as $tenant) {
        DB::table('platform_metrics')->updateOrInsert(
            ['tenant_id' => $tenant->id],
            ['setup_completed' => true, 'standards_in_use' => json_encode(['ISO 45001:2018'])],
        );
        assign($solo, $tenant, Carbon::now()->subMonths(2));
        visited($solo, $tenant, Carbon::now()->subDay());
    }

    $standards = CoverageData::forUser($admin)['standards'];

    expect($standards)->toHaveCount(1)
        ->and($standards[0])->toBe(['code' => 'ISO 45001:2018', 'clients' => 2, 'consultants' => 1]);
});

it('leaves archived clients out — nobody is expected to serve a closed account', function () {
    $admin = $this->superAdmin();

    $live = $this->provision('Live Client', 'live-client');
    $archived = $this->provision('Closed Client', 'closed-client');
    rollup($live);
    rollup($archived);
    $archived->update(['status' => 'archived']);

    $data = CoverageData::forUser($admin);

    expect($data['summary']['clients'])->toBe(1)
        ->and(array_column($data['uncovered'], 'slug'))->toBe(['live-client']);
});

it('serves the page to a super admin and forbids it to a consultant', function () {
    $admin = $this->superAdmin();
    $consultant = $this->consultant();

    $this->actingAsPlatform($admin)
        ->get('http://localhost/coverage')
        ->assertOk();

    // R-4: the rail hides the entry, and the server refuses it — the client is never the gate.
    $this->actingAsPlatform($consultant)
        ->get('http://localhost/coverage')
        ->assertForbidden();
});

it('records the assignment history the page reads', function () {
    $admin = $this->superAdmin();
    $consultant = $this->consultant(['email' => 'sarah@qms.test', 'name' => 'Sarah']);
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    $this->actingAsPlatform($admin)
        ->post("http://localhost/organizations/{$tenant->slug}/consultants", ['consultant_id' => $consultant->id]);

    $feed = CoverageData::forUser($admin)['assignments'];

    expect($feed)->toHaveCount(1)
        ->and($feed[0]['action'])->toBe('assigned_consultant')
        ->and($feed[0]['consultant'])->toBe('Sarah')
        ->and($feed[0]['tenantSlug'])->toBe('acme');
});
