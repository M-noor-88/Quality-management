<?php

declare(strict_types=1);

use App\Modules\Tenancy\Models\Tenant;
use App\Modules\Tenancy\Support\PlatformHealthData;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

/*
| System health — is the platform itself working, and what is it costing?
|
| The page reads central tables only and turns them into four answers: is the rollup still running,
| are background jobs failing, what is evidence costing, and are the seats real. These tests pin the
| rules that make those four mean something — in particular the several places where a naive read of
| a column whose default is `0` would produce a confident lie.
*/

/**
 * Give a client a rollup row. `refreshedAt` is the whole point of most of these tests, so it is the
 * first argument; passing `null` models a client the job has never reached.
 */
function metric(Tenant $tenant, ?Carbon $refreshedAt, array $attributes = []): void
{
    DB::table('platform_metrics')->updateOrInsert(
        ['tenant_id' => $tenant->id],
        [
            'refreshed_at' => $refreshedAt?->toDateTimeString(),
            'users_count' => 0,
            'active_users_30d' => 0,
            'storage_bytes' => 0,
            'setup_completed' => true,
            'standards_in_use' => json_encode([]),
            ...$attributes,
        ],
    );
}

/** Back-date a client's onboarding. `tenants` carries no append-only trigger, so this is a plain update. */
function onboardedAt(Tenant $tenant, Carbon $at): void
{
    DB::table('tenants')->where('id', $tenant->id)->update(['created_at' => $at->toDateTimeString()]);
}

/** Record a failed job the way the queue would. */
function failedJob(string $displayName, Carbon $at, string $exception = "RuntimeException: boom\n#0 /app/x.php"): void
{
    DB::table('failed_jobs')->insert([
        'uuid' => (string) Str::uuid(),
        'connection' => 'redis',
        'queue' => 'default',
        'payload' => json_encode(['displayName' => $displayName]),
        'exception' => $exception,
        'failed_at' => $at->toDateTimeString(),
    ]);
}

beforeEach(function () {
    DB::table('failed_jobs')->delete();
    DB::table('platform_metrics_history')->delete();
});

// ── Access ──────────────────────────────────────────────────────────────────────────────────

it('is super-admin only', function () {
    $consultant = $this->consultant();

    $this->actingAsPlatform($consultant)
        ->get('http://localhost/system-health')
        ->assertForbidden();

    $this->actingAsPlatform($this->superAdmin())
        ->get('http://localhost/system-health')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Platform/Health/Index')->has('health'));
});

// ── 1. Rollup freshness ─────────────────────────────────────────────────────────────────────

it('reports a recent rollup as healthy and an old one as down', function () {
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    metric($tenant, Carbon::now()->subMinutes(10));
    expect(PlatformHealthData::build()['rollup']['state'])->toBe('ok');

    // Past one missed tick, but not yet six.
    metric($tenant, Carbon::now()->subMinutes(PlatformHealthData::ROLLUP_LATE_MINUTES + 5));
    expect(PlatformHealthData::build()['rollup']['state'])->toBe('warn');

    metric($tenant, Carbon::now()->subMinutes(PlatformHealthData::ROLLUP_DOWN_MINUTES + 60));
    expect(PlatformHealthData::build()['rollup']['state'])->toBe('down');
});

it('does not call an empty platform healthy', function () {
    // Nothing to roll up is not the same fact as everything rolled up. Green here would be the
    // page's first lie: it would report a verdict it has not earned.
    expect(PlatformHealthData::build()['rollup']['state'])->toBe('idle');
});

it('measures a lagging client against the last run, not against the clock', function () {
    // This is the distinction the whole panel rests on. If the scheduler died, every client is
    // equally stale and none of them is individually at fault — listing them all would bury the one
    // row that genuinely broke.
    $ok = $this->provision('Fresh Foods', 'fresh');
    $behind = $this->provision('Lagging Logistics', 'lagging');

    metric($ok, Carbon::now()->subMinutes(20));
    metric($behind, Carbon::now()->subMinutes(20)->subDays(3));

    $rollup = PlatformHealthData::build()['rollup'];

    expect($rollup['state'])->toBe('ok')
        ->and($rollup['stale'])->toHaveCount(1)
        ->and($rollup['stale'][0]['slug'])->toBe('lagging');
});

it('does not list every client as lagging when the whole job has stopped', function () {
    $a = $this->provision('Alpha Ltd', 'alpha');
    $b = $this->provision('Beta Ltd', 'beta');

    // The job died two days ago; both clients were rolled up in the same final run.
    $lastRun = Carbon::now()->subDays(2);
    metric($a, $lastRun);
    metric($b, $lastRun->copy()->subMinutes(2));

    $rollup = PlatformHealthData::build()['rollup'];

    expect($rollup['state'])->toBe('down')
        ->and($rollup['stale'])->toBeEmpty();
});

it('separates a client the job skipped from one provisioned since the last run', function () {
    $skipped = $this->provision('Skipped Industries', 'skipped');
    $brandNew = $this->provision('Brand New Co', 'brand-new');
    $healthy = $this->provision('Healthy Ltd', 'healthy');

    // The last run was an hour ago. `skipped` existed well before it and still has no row; the
    // brand-new client was provisioned after it and simply has not come round yet.
    onboardedAt($skipped, Carbon::now()->subDays(30));
    onboardedAt($brandNew, Carbon::now()->subMinutes(5));
    metric($healthy, Carbon::now()->subMinutes(60));

    $rollup = PlatformHealthData::build()['rollup'];

    expect($rollup['missing'])->toHaveCount(1)
        ->and($rollup['missing'][0]['slug'])->toBe('skipped')
        ->and($rollup['pending'])->toBe(1)
        ->and($rollup['rolledUp'])->toBe(1)
        ->and($rollup['clients'])->toBe(3);
});

it('leaves archived clients out of every panel', function () {
    // Nobody expects a closed account to be rolled up, signed into, or to cost storage. Counting
    // one would manufacture a failure out of an account that was deliberately shut.
    $live = $this->provision('Live Ltd', 'live');
    $archived = $this->provision('Closed Ltd', 'closed');

    onboardedAt($archived, Carbon::now()->subYear());
    DB::table('tenants')->where('id', $archived->id)->update(['status' => 'archived']);
    metric($live, Carbon::now()->subMinutes(10));

    $data = PlatformHealthData::build();

    expect($data['scope']['clients'])->toBe(1)
        ->and($data['rollup']['missing'])->toBeEmpty()
        ->and($data['rollup']['pending'])->toBe(0);
});

// ── 2. Background jobs ──────────────────────────────────────────────────────────────────────

it('collapses failures of the same job into one row with its count', function () {
    // Rule 13: twelve failures of one job is one broken job. Twelve near-identical rows read as
    // twelve problems and push everything else off the card.
    failedJob('App\\Jobs\\SendRemindersJob', Carbon::now()->subHour());
    failedJob('App\\Jobs\\SendRemindersJob', Carbon::now()->subHours(2));
    failedJob('App\\Jobs\\SendRemindersJob', Carbon::now()->subHours(3));
    failedJob('App\\Jobs\\OtherJob', Carbon::now()->subHours(4));

    $jobs = PlatformHealthData::build()['jobs'];

    expect($jobs['failed'])->toBe(4)
        ->and($jobs['groups'])->toHaveCount(2)
        // Busiest first, and the namespace is stripped — the basename is what a reader recognises.
        ->and($jobs['groups'][0]['job'])->toBe('SendRemindersJob')
        ->and($jobs['groups'][0]['count'])->toBe(3)
        ->and($jobs['groups'][0]['message'])->toBe('RuntimeException: boom');
});

it('distinguishes failures that still need a person from old ones on record', function () {
    failedJob('App\\Jobs\\StaleJob', Carbon::now()->subDays(9));

    $jobs = PlatformHealthData::build()['jobs'];

    expect($jobs['failed'])->toBe(1)
        ->and($jobs['failedRecent'])->toBe(0)
        // Old failures are worth reading once, not worth an alarm.
        ->and($jobs['state'])->toBe('warn');

    failedJob('App\\Jobs\\FreshJob', Carbon::now()->subMinutes(30));

    expect(PlatformHealthData::build()['jobs']['state'])->toBe('down');
});

it('reports a queue depth rather than failing the page', function () {
    // The queue backend is the one thing on this page that can be outside PostgreSQL. Whatever it
    // answers, the page must still render — a health page that goes down with the thing it monitors
    // is worse than no health page.
    $jobs = PlatformHealthData::build()['jobs'];

    expect($jobs)->toHaveKey('depth')
        ->and($jobs['depth'])->toBeIn([null, 0])
        ->and($jobs['connection'])->toBe(config('queue.default'));
});

it('survives a queue backend it cannot reach', function () {
    // A health page must never go down with the thing it monitors (§5 rule 34). The queue-depth
    // call is the one read on this page that can reach outside PostgreSQL, so an unreachable
    // backend has to degrade to "unavailable" rather than 500 the page that exists to report it.
    //
    // Faked at the facade rather than by repointing `queue.default` at a dead port: tenancy
    // provisions through queued jobs that carry a Tenant, so rewriting the queue config mid-suite
    // sends those jobs somewhere they are never run and every later test dies restoring the model.
    // Swapping the facade keeps the blast radius inside this test.
    Queue::shouldReceive('size')->andThrow(new RuntimeException('Connection refused'));

    $jobs = PlatformHealthData::build()['jobs'];

    expect($jobs['depth'])->toBeNull()
        // The rest of the panel comes from the database and must be unaffected.
        ->and($jobs['failed'])->toBe(0)
        ->and($jobs['state'])->toBe('ok');
});

// ── 3. Evidence storage ─────────────────────────────────────────────────────────────────────

it('reports storage without a verdict and names who carries it', function () {
    $big = $this->provision('Big Uploads Ltd', 'big');
    $small = $this->provision('Small Uploads Ltd', 'small');
    $none = $this->provision('No Uploads Ltd', 'none');

    metric($big, Carbon::now()->subMinutes(5), ['storage_bytes' => 9_000_000]);
    metric($small, Carbon::now()->subMinutes(5), ['storage_bytes' => 1_000_000]);
    metric($none, Carbon::now()->subMinutes(5), ['storage_bytes' => 0]);

    $storage = PlatformHealthData::build()['storage'];

    expect($storage['totalBytes'])->toBe(10_000_000)
        // A client with no evidence is not a storage consumer; a table of zero-byte rows buries
        // the clients that actually account for the bill.
        ->and($storage['top'])->toHaveCount(2)
        ->and($storage['top'][0]['slug'])->toBe('big')
        ->and($storage['top'][0]['share'])->toBe(90.0)
        // Rule 7: the denominator is the whole scope, not the visible rows.
        ->and($storage['clients'])->toBe(2)
        ->and($storage['scope'])->toBe(3);
});

it('states no storage growth until two daily snapshots exist', function () {
    // Rule 1: a trend that cannot be measured is not drawn. One data point is not a measurement.
    $tenant = $this->provision('Acme Ltd', 'acme');
    metric($tenant, Carbon::now()->subMinutes(5), ['storage_bytes' => 5_000_000]);

    DB::table('platform_metrics_history')->insert([
        'tenant_id' => $tenant->id,
        'captured_on' => Carbon::today()->toDateString(),
        'storage_bytes' => 5_000_000,
    ]);

    expect(PlatformHealthData::build()['storage']['growthBytes'])->toBeNull();

    DB::table('platform_metrics_history')->insert([
        'tenant_id' => $tenant->id,
        'captured_on' => Carbon::today()->subDays(4)->toDateString(),
        'storage_bytes' => 3_000_000,
    ]);

    $storage = PlatformHealthData::build()['storage'];

    expect($storage['growthBytes'])->toBe(2_000_000)
        // Rule 2: the span actually measured, never the window we asked for.
        ->and($storage['spanDays'])->toBe(4);
});

it('does not report zeros as a storage measurement before the first rollup', function () {
    $tenant = $this->provision('Acme Ltd', 'acme');
    metric($tenant, null);

    expect(PlatformHealthData::build()['storage']['measured'])->toBeFalse();
});

// ── 4. Seat adoption ────────────────────────────────────────────────────────────────────────

it('finds a live client with seats issued and nobody signing in', function () {
    $dormant = $this->provision('Dormant Ltd', 'dormant');
    $busy = $this->provision('Busy Ltd', 'busy');

    metric($dormant, Carbon::now()->subMinutes(5), [
        'users_count' => 40,
        'active_users_30d' => 0,
        'last_activity_at' => Carbon::now()->subMonths(4)->toDateTimeString(),
    ]);
    metric($busy, Carbon::now()->subMinutes(5), [
        'users_count' => 10,
        'active_users_30d' => 8,
        'last_activity_at' => Carbon::now()->subDay()->toDateTimeString(),
    ]);

    $adoption = PlatformHealthData::build()['adoption'];

    expect($adoption['dormant'])->toHaveCount(1)
        ->and($adoption['dormant'][0]['slug'])->toBe('dormant')
        ->and($adoption['dormant'][0]['users'])->toBe(40)
        ->and($adoption['seats'])->toBe(50)
        ->and($adoption['active'])->toBe(8)
        ->and($adoption['rate'])->toBe(16)
        ->and($adoption['state'])->toBe('warn');
});

it('does not report a client as dormant when the figure has not been collected yet', function () {
    // The trap this page was built around. `active_users_30d` defaults to 0, so on the first
    // morning after deploy the naive read reports every live client as dormant. A workspace that
    // was demonstrably used inside the window while its active-seat count reads zero is a
    // contradiction, not an idle client — so it is excluded and counted as unmeasured instead.
    $tenant = $this->provision('Recently Used Ltd', 'recent');

    metric($tenant, Carbon::now()->subMinutes(5), [
        'users_count' => 12,
        'active_users_30d' => 0,
        'last_activity_at' => Carbon::now()->subDays(2)->toDateTimeString(),
    ]);

    $adoption = PlatformHealthData::build()['adoption'];

    expect($adoption['dormant'])->toBeEmpty()
        ->and($adoption['unmeasured'])->toBe(1)
        ->and($adoption['measured'])->toBe(0)
        // The contradictory client is out of the rate too, so the figure it produces is honest.
        ->and($adoption['seats'])->toBe(0)
        ->and($adoption['rate'])->toBeNull();
});

it('keeps a genuinely idle client with no recent activity in the dormant list', function () {
    // The mirror of the test above: no activity inside the window means the zero IS the
    // measurement, and the client must not be excused as unmeasured.
    $tenant = $this->provision('Truly Idle Ltd', 'idle');

    metric($tenant, Carbon::now()->subMinutes(5), [
        'users_count' => 12,
        'active_users_30d' => 0,
        'last_activity_at' => Carbon::now()->subMonths(6)->toDateTimeString(),
    ]);

    $adoption = PlatformHealthData::build()['adoption'];

    expect($adoption['dormant'])->toHaveCount(1)
        ->and($adoption['measured'])->toBe(1)
        ->and($adoption['unmeasured'])->toBe(0);
});

it('does not count a client still onboarding as dormant', function () {
    // A client with nobody signing in because it has not started yet is the Onboarding pipeline's
    // subject. Reporting it here as neglect is the same client counted twice.
    $tenant = $this->provision('Not Started Ltd', 'not-started');

    metric($tenant, Carbon::now()->subMinutes(5), [
        'users_count' => 5,
        'active_users_30d' => 0,
        'setup_completed' => false,
        'last_activity_at' => null,
    ]);

    expect(PlatformHealthData::build()['adoption']['dormant'])->toBeEmpty();
});

it('reports no adoption rate at all when no seat has been issued', function () {
    // Rule 5: zero and "not applicable" are different facts. "Nobody has been given a login" and
    // "everybody has one and ignores it" must not render the same.
    $tenant = $this->provision('No Seats Ltd', 'no-seats');
    metric($tenant, Carbon::now()->subMinutes(5), ['users_count' => 0, 'active_users_30d' => 0]);

    $adoption = PlatformHealthData::build()['adoption'];

    expect($adoption['rate'])->toBeNull()
        // And a client nobody can log into does not get a 0% bar that reads as neglect.
        ->and($adoption['bars'])->toBeEmpty();
});

it('orders the seat-usage breakdown worst first', function () {
    $low = $this->provision('Low Ltd', 'low');
    $high = $this->provision('High Ltd', 'high');

    metric($low, Carbon::now()->subMinutes(5), ['users_count' => 10, 'active_users_30d' => 1, 'last_activity_at' => Carbon::now()->subDay()->toDateTimeString()]);
    metric($high, Carbon::now()->subMinutes(5), ['users_count' => 10, 'active_users_30d' => 9, 'last_activity_at' => Carbon::now()->subDay()->toDateTimeString()]);

    $bars = PlatformHealthData::build()['adoption']['bars'];

    expect($bars[0]['slug'])->toBe('low')
        ->and($bars[0]['percent'])->toBe(10)
        ->and($bars[0]['tone'])->toBe('warn')
        ->and($bars[1]['slug'])->toBe('high')
        ->and($bars[1]['tone'])->toBeNull();
});

// ── Signal band ─────────────────────────────────────────────────────────────────────────────

it('gives every signal a state and a supporting line', function () {
    $tenant = $this->provision('Acme Ltd', 'acme');
    metric($tenant, Carbon::now()->subMinutes(5), ['users_count' => 4, 'active_users_30d' => 3, 'last_activity_at' => Carbon::now()->subDay()->toDateTimeString()]);

    $signals = PlatformHealthData::build()['signals'];

    expect($signals)->toHaveCount(4);

    foreach ($signals as $signal) {
        expect($signal['state'])->toBeIn(['ok', 'warn', 'down', 'info', 'idle'])
            // Rule 6: a figure without a denominator or a consequence is decoration.
            ->and($signal['detail'])->not->toBeEmpty()
            ->and($signal['headline'])->not->toBeEmpty();
    }
});

it('agrees with the panel each signal summarises', function () {
    // The band restates conclusions the panels already reached, so the two can never disagree.
    $tenant = $this->provision('Acme Ltd', 'acme');
    metric($tenant, Carbon::now()->subDays(3));

    $data = PlatformHealthData::build();
    $signals = collect($data['signals'])->keyBy('key');

    expect($signals['rollup']['state'])->toBe($data['rollup']['state'])
        ->and($signals['jobs']['state'])->toBe($data['jobs']['state'])
        ->and($signals['adoption']['state'])->toBe($data['adoption']['state']);
});
