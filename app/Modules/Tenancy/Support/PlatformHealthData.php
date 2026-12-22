<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Support;

use App\Modules\Tenancy\Enums\TenantStatus;
use App\Modules\Tenancy\Jobs\RefreshPlatformMetricsJob;
use App\Modules\Tenancy\Models\PlatformMetric;
use App\Modules\Tenancy\Models\PlatformMetricHistory;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Throwable;

/**
 * Shapes System health: **is the platform itself working, and what is it costing?**
 *
 * Every other Console page answers a question about the *clients*. This one answers the question
 * underneath all of them — whether the machinery that produces those answers is still running.
 * Nothing in the Console reported that before, which meant the two worst failures were both silent:
 *
 *  1. **the hourly rollup stops** and every figure in the Console quietly freezes at whatever it
 *     last was. Production runs on cPanel with a single system cron driving `schedule:run`, which
 *     in turn drives both the rollup and a short-lived queue worker; if that one cron dies, the
 *     dashboard keeps rendering confident numbers that are days old and says nothing; and
 *  2. **a single tenant throws** inside the rollup loop. Every read in
 *     {@see RefreshPlatformMetricsJob} is `to_regclass`-guarded and falls
 *     back to zero, so a client whose migrations never ran renders as a client with no findings and
 *     no users — indistinguishable from a healthy quiet one.
 *
 * ## Why the page is cheap, and stays cheap
 *
 * It reads **central tables only** — `tenants`, `platform_metrics`, `platform_metrics_history`,
 * `failed_jobs` — plus one queue-depth call. No tenant schema is entered. The version of this page
 * that asks each client's schema for its own disk usage and active seats costs one schema switch
 * per client per request and gets slower with every client signed; the rollup job already walks
 * every tenant once an hour, so it does that work instead and writes flat rows here. The page is a
 * constant number of queries whether the firm has 20 clients or 500.
 *
 * ## The two columns this page unblocked
 *
 * `active_users_30d` and `storage_bytes` were declared in the original `platform_metrics` migration
 * and never written by anything. The job now fills both. That leaves one honesty problem: a column
 * whose default is `0` cannot distinguish **"measured, and it is zero"** from **"never measured"**,
 * and on the first day after deploy the naive read reports every live client as dormant. See
 * {@see adoption()} for how that is resolved rather than papered over.
 *
 * **Super admin only.** Infrastructure state, the firm's disk bill and portfolio-wide adoption are
 * not a consultant's business; the rail already hides the entry and the controller enforces the
 * same rule server-side (R-4: never trust the client to enforce scope). Because of that there is no
 * per-consultant scoping here — the scope is always the whole portfolio.
 *
 * Read-only and derived: no new table, no new column, no writes.
 */
final class PlatformHealthData
{
    /** How often {@see RefreshPlatformMetricsJob} is scheduled. */
    public const ROLLUP_EVERY_MINUTES = 60;

    /**
     * One missed tick. The scheduler fires hourly, so anything inside 90 minutes is a normal run
     * that has simply not landed yet — flagging at 61 minutes would cry wolf every hour.
     */
    public const ROLLUP_LATE_MINUTES = 90;

    /** Six consecutive missed ticks. At this point the cron is not late, it is not running. */
    public const ROLLUP_DOWN_MINUTES = 360;

    /** A live client nobody has signed into for this long is dormant, not merely quiet. */
    public const DORMANT_AFTER_DAYS = 30;

    /** Failures newer than this are the ones a person still has to do something about. */
    private const FAILURE_WINDOW_HOURS = 24;

    /** Rows kept in the failure list and the storage table — both are windows, not registers. */
    private const LIST_LIMIT = 12;

    /** How far back the adoption trend looks. */
    private const TREND_DAYS = 30;

    /**
     * The System health payload.
     *
     * @return array<string, mixed>
     */
    public static function build(): array
    {
        // Archived clients are excluded throughout: a closed account is not expected to be rolled
        // up, not expected to have anyone signing in, and its evidence is not a live cost. Counting
        // it would manufacture failures out of accounts that were deliberately shut.
        $tenants = Tenant::query()
            ->get(['id', 'name', 'slug', 'status', 'created_at'])
            ->reject(fn (Tenant $t): bool => $t->status === TenantStatus::Archived)
            ->values();

        $metrics = PlatformMetric::query()
            ->whereIn('tenant_id', $tenants->pluck('id')->all())
            ->get()
            ->keyBy('tenant_id');

        // Fetched once and shared by the two series this page draws, rather than queried per panel.
        $snapshots = PlatformAnalyticsData::snapshots(self::history());

        $rollup = self::rollup($tenants, $metrics);
        $jobs = self::jobs();
        $storage = self::storage($tenants, $metrics, $snapshots);
        $adoption = self::adoption($tenants, $metrics, $snapshots);

        return [
            'signals' => self::signals($rollup, $jobs, $storage, $adoption),
            'rollup' => $rollup,
            'jobs' => $jobs,
            'storage' => $storage,
            'adoption' => $adoption,
            'scope' => [
                'clients' => $tenants->count(),
                'live' => $metrics->filter(fn (PlatformMetric $m): bool => $m->setup_completed)->count(),
                'suspended' => $tenants->where('status', TenantStatus::Suspended)->count(),
            ],
            'generatedAt' => Carbon::now()->toIso8601String(),
        ];
    }

    // ── Signals ─────────────────────────────────────────────────────────────────────────────

    /**
     * The four one-line verdicts across the top: what is fine, what needs a look, what is down.
     *
     * Each tile restates a conclusion the panel below it already reached, so the band and the
     * detail can never disagree — the panels own the judgement, this only arranges it. `idle` is a
     * distinct state from `ok` and matters: a platform with no clients yet is not healthy, it is
     * unmeasured, and painting it green would be the page's first lie.
     *
     * @param  array<string, mixed>  $rollup
     * @param  array<string, mixed>  $jobs
     * @param  array<string, mixed>  $storage
     * @param  array<string, mixed>  $adoption
     * @return list<array<string, mixed>>
     */
    private static function signals(array $rollup, array $jobs, array $storage, array $adoption): array
    {
        $behind = count($rollup['stale']) + count($rollup['missing']);

        return [
            [
                'key' => 'rollup',
                'label' => 'Data freshness',
                'state' => $rollup['state'],
                'headline' => match ($rollup['state']) {
                    'idle' => 'No clients',
                    'down' => 'Not running',
                    default => $rollup['ageMinutes'] === null ? 'Never run' : self::humanMinutes($rollup['ageMinutes']),
                },
                'detail' => match (true) {
                    $rollup['state'] === 'idle' => 'Nothing to roll up yet.',
                    $rollup['ageMinutes'] === null => 'The rollup has never completed. Every figure in the Console is a default, not a measurement.',
                    $rollup['state'] === 'down' => 'The hourly rollup has not completed in hours. Every figure in the Console is frozen at its last run.',
                    $behind > 0 => $behind.' '.($behind === 1 ? 'client is' : 'clients are').' behind the rest of the portfolio.',
                    default => 'Every client was rolled up in the last run.',
                },
            ],
            [
                'key' => 'jobs',
                'label' => 'Background jobs',
                'state' => $jobs['state'],
                'headline' => $jobs['failed'] === 0
                    ? 'No failures'
                    : $jobs['failed'].' failed',
                'detail' => match (true) {
                    $jobs['failed'] === 0 && $jobs['depth'] === null => 'Nothing has failed. Queue depth is unavailable.',
                    $jobs['failed'] === 0 => 'Nothing has failed. '.($jobs['depth'] === 0 ? 'The queue is empty.' : $jobs['depth'].' waiting to run.'),
                    $jobs['failedRecent'] > 0 => $jobs['failedRecent'].' in the last '.self::FAILURE_WINDOW_HOURS.' hours.',
                    default => 'None in the last '.self::FAILURE_WINDOW_HOURS.' hours — these are old and can be cleared.',
                },
            ],
            [
                'key' => 'storage',
                'label' => 'Evidence storage',
                // Growth is not a fault. There is no quota recorded anywhere in the system, so this
                // page will not invent a threshold and colour a number against it — it reports the
                // figure and leaves the judgement to the person who knows the hosting plan.
                'state' => $storage['measured'] ? 'info' : 'idle',
                'headline' => $storage['measured'] ? self::humanBytes($storage['totalBytes']) : 'Not measured',
                'detail' => $storage['measured']
                    ? ($storage['clients'] === 0
                        ? 'No client has uploaded evidence yet.'
                        : 'Across '.$storage['clients'].' of '.$storage['scope'].' '.($storage['scope'] === 1 ? 'client' : 'clients').'.')
                    : 'Awaiting the first rollup that records file sizes.',
            ],
            [
                'key' => 'adoption',
                'label' => 'Seats in use',
                'state' => $adoption['state'],
                'headline' => $adoption['rate'] === null ? '—' : $adoption['rate'].'%',
                'detail' => match (true) {
                    $adoption['measured'] === 0 => 'Awaiting the first rollup that records sign-in activity.',
                    $adoption['seats'] === 0 => 'No client has created a user yet.',
                    count($adoption['dormant']) > 0 => count($adoption['dormant']).' live '.(count($adoption['dormant']) === 1 ? 'client has' : 'clients have').' nobody signing in.',
                    default => $adoption['active'].' of '.$adoption['seats'].' seats used in the last '.self::DORMANT_AFTER_DAYS.' days.',
                },
            ],
        ];
    }

    // ── 1. Is the data you are reading true? ────────────────────────────────────────────────

    /**
     * Rollup freshness — the panel every other number in the Console depends on.
     *
     * Two failures are separated here because they need different responses, and merging them
     * would hide which one you are looking at:
     *
     *  - **the job stopped** — measured from the *newest* `refreshed_at` against now. One number,
     *    portfolio-wide, and the fix is on the server.
     *  - **one client is behind** — measured against the newest run rather than against now. That
     *    distinction is the whole point: if the cron died, every client is equally stale and none
     *    of them is individually at fault, so comparing each against `now()` would list the entire
     *    portfolio as broken and bury the one row that actually is.
     *
     * A client provisioned *after* the last run has not been skipped, it simply has not come round
     * yet — counted as `pending` and kept out of the fault lists, or every onboarding would raise
     * a false alarm for its first hour.
     *
     * @param  Collection<int, Tenant>  $tenants
     * @param  Collection<string, PlatformMetric>  $metrics
     * @return array<string, mixed>
     */
    private static function rollup(Collection $tenants, Collection $metrics): array
    {
        $stamps = $metrics->pluck('refreshed_at')->filter()->values();
        $newest = $stamps->max();
        $oldest = $stamps->min();

        // Whole minutes, floored — `diffInMinutes` on Carbon 3 returns a float.
        $ageMinutes = $newest === null ? null : (int) floor(Carbon::now()->diffInMinutes($newest, absolute: true));

        $state = match (true) {
            $tenants->isEmpty() => 'idle',
            $ageMinutes === null => 'down',
            $ageMinutes >= self::ROLLUP_DOWN_MINUTES => 'down',
            $ageMinutes >= self::ROLLUP_LATE_MINUTES => 'warn',
            default => 'ok',
        };

        $behindCutoff = $newest?->copy()->subMinutes(self::ROLLUP_LATE_MINUTES);

        $stale = [];
        $missing = [];
        $pending = 0;

        foreach ($tenants as $tenant) {
            $refreshedAt = $metrics->get($tenant->getKey())?->refreshed_at;

            if ($refreshedAt === null) {
                // Never rolled up. Only a fault if a run has happened since it was provisioned.
                if ($newest !== null && $tenant->created_at !== null && $tenant->created_at->lt($newest)) {
                    $missing[] = self::client($tenant) + ['createdAt' => $tenant->created_at->toIso8601String()];
                } else {
                    $pending++;
                }

                continue;
            }

            if ($behindCutoff !== null && $refreshedAt->lt($behindCutoff)) {
                $stale[] = self::client($tenant) + [
                    'refreshedAt' => $refreshedAt->toIso8601String(),
                    'minutesBehind' => (int) floor($newest->diffInMinutes($refreshedAt, absolute: true)),
                ];
            }
        }

        usort($stale, static fn (array $a, array $b): int => $b['minutesBehind'] <=> $a['minutesBehind']);

        return [
            'state' => $state,
            'newestAt' => $newest?->toIso8601String(),
            'oldestAt' => $oldest?->toIso8601String(),
            'ageMinutes' => $ageMinutes,
            'expectedEveryMinutes' => self::ROLLUP_EVERY_MINUTES,
            'lateAfterMinutes' => self::ROLLUP_LATE_MINUTES,
            'clients' => $tenants->count(),
            'rolledUp' => $stamps->count(),
            'pending' => $pending,
            'stale' => $stale,
            'missing' => $missing,
        ];
    }

    // ── 2. Is the machinery that produces it still running? ─────────────────────────────────

    /**
     * Queue and failed jobs.
     *
     * The rollup above tells you the data froze; this tells you why. On the production host a
     * single cron drives `schedule:run`, which fires both the rollup and a short-lived
     * `queue:work --stop-when-empty`. A rising queue depth with a stale rollup means that cron is
     * gone; failures with a fresh rollup mean a specific job is broken.
     *
     * Depth comes from `Queue::size()` rather than a hand-rolled Redis `LLEN`, so it stays correct
     * across drivers and key prefixes and counts delayed and reserved jobs the way the framework
     * does. It is also the one call on this page that can reach outside PostgreSQL, so it is
     * wrapped: **an unreachable Redis must degrade to "unavailable", never to a 500 on the page
     * whose job is to tell you something is wrong.** A health page that goes down with the thing it
     * monitors is worse than no health page.
     *
     * Failures are grouped by job class. Twelve failures of one job is one broken job, and a list
     * of twelve near-identical rows reads as twelve problems.
     *
     * @return array<string, mixed>
     */
    private static function jobs(): array
    {
        $connection = (string) config('queue.default');

        $depth = null;
        try {
            $depth = (int) Queue::size();
        } catch (Throwable) {
            // Redis (or whatever backs the queue) is unreachable. That is itself worth saying, and
            // the panel says it — but not by taking this page down with it.
            $depth = null;
        }

        $failedTable = DB::connection('pgsql')->table('failed_jobs');
        $recentSince = Carbon::now()->subHours(self::FAILURE_WINDOW_HOURS);

        $failed = (int) $failedTable->count();
        $failedRecent = (int) DB::connection('pgsql')->table('failed_jobs')
            ->where('failed_at', '>=', $recentSince)
            ->count();

        $rows = DB::connection('pgsql')->table('failed_jobs')
            ->orderByDesc('failed_at')
            ->limit(200)
            ->get(['uuid', 'queue', 'payload', 'exception', 'failed_at']);

        /** @var array<string, array<string, mixed>> $groups */
        $groups = [];
        foreach ($rows as $row) {
            $job = self::jobName((string) $row->payload);
            $failedAt = Carbon::parse($row->failed_at);

            if (! isset($groups[$job])) {
                $groups[$job] = [
                    'job' => $job,
                    'queue' => (string) $row->queue,
                    'count' => 0,
                    'newestAt' => $failedAt->toIso8601String(),
                    'message' => self::exceptionSummary((string) $row->exception),
                ];
            }

            $groups[$job]['count']++;
        }

        $groups = array_values($groups);
        usort($groups, static fn (array $a, array $b): int => [$b['count'], $b['newestAt']] <=> [$a['count'], $a['newestAt']]);

        return [
            'state' => match (true) {
                $failedRecent > 0 => 'down',
                $failed > 0 => 'warn',
                default => 'ok',
            },
            'connection' => $connection,
            'depth' => $depth,
            'failed' => $failed,
            'failedRecent' => $failedRecent,
            'windowHours' => self::FAILURE_WINDOW_HOURS,
            'newestFailureAt' => $groups === [] ? null : $groups[0]['newestAt'],
            'groups' => array_slice($groups, 0, self::LIST_LIMIT),
        ];
    }

    /**
     * The readable job name out of a serialized queue payload. Laravel writes `displayName`; a
     * payload that predates it, or one this app did not write, falls back to something honest
     * rather than to an empty cell.
     */
    private static function jobName(string $payload): string
    {
        /** @var array<string, mixed>|null $decoded */
        $decoded = json_decode($payload, true);

        $name = is_array($decoded) ? ($decoded['displayName'] ?? $decoded['job'] ?? null) : null;

        if (! is_string($name) || $name === '') {
            return 'Unknown job';
        }

        // The class basename is what a reader recognises; the namespace is noise in a table cell.
        return class_basename($name);
    }

    /** The first line of a stack trace — the exception class and its message, nothing below it. */
    private static function exceptionSummary(string $exception): string
    {
        $first = trim(strtok($exception, "\n") ?: '');

        return $first === '' ? 'No exception recorded' : mb_strimwidth($first, 0, 200, '…');
    }

    // ── 3. What is it costing? ──────────────────────────────────────────────────────────────

    /**
     * Evidence storage across the portfolio, and who is carrying it.
     *
     * **Deliberately not a `TrendCard`.** Every trend card on the Console carries a `polarity` that
     * colours its delta good or bad, and storage genuinely has neither: rising evidence volume is a
     * client using the product, which is the outcome the firm wants, *and* a cost against a hosting
     * quota. Forcing a polarity would paint healthy growth red or paint an approaching disk limit
     * green, and both are the exact dashboard lie rule 3 exists to prevent. So the panel states the
     * figure and the measured change over the span, without a verdict attached.
     *
     * Nothing in the system records the hosting quota, so no percentage-of-capacity is shown
     * either. A denominator that does not exist cannot be invented for the sake of a nicer gauge.
     *
     * @param  Collection<int, Tenant>  $tenants
     * @param  Collection<string, PlatformMetric>  $metrics
     * @return array<string, mixed>
     */
    private static function storage(Collection $tenants, Collection $metrics, Collection $snapshots): array
    {
        $measured = $metrics->contains(fn (PlatformMetric $m): bool => $m->refreshed_at !== null);
        $total = (int) $metrics->sum('storage_bytes');

        $rows = [];
        foreach ($tenants as $tenant) {
            $bytes = (int) ($metrics->get($tenant->getKey())?->storage_bytes ?? 0);

            // A client with no evidence is not a storage consumer, and a table of zero-byte rows
            // buries the three clients that actually account for the bill (rule 14).
            if ($bytes === 0) {
                continue;
            }

            $rows[] = self::client($tenant) + [
                'bytes' => $bytes,
                'share' => $total > 0 ? round($bytes / $total * 100, 1) : 0.0,
            ];
        }

        usort($rows, static fn (array $a, array $b): int => $b['bytes'] <=> $a['bytes']);

        [$growth, $spanDays] = self::storageGrowth($snapshots);

        return [
            'measured' => $measured,
            'totalBytes' => $total,
            'clients' => count($rows),
            'scope' => $tenants->count(),
            'growthBytes' => $growth,
            'spanDays' => $spanDays,
            'top' => array_slice($rows, 0, self::LIST_LIMIT),
        ];
    }

    /**
     * Change in total evidence bytes over the measured span, stated without a verdict.
     *
     * Returns `[null, null]` until two distinct daily snapshots exist — the same rule the trend
     * cards follow. A growth figure derived from one data point is not a measurement.
     *
     * @param  Collection<string, Collection<int, PlatformMetricHistory>>  $snapshots
     * @return array{0: int|null, 1: int|null}
     */
    private static function storageGrowth(Collection $snapshots): array
    {
        if ($snapshots->count() < 2) {
            return [null, null];
        }

        $series = PlatformAnalyticsData::seriesFrom(
            $snapshots,
            fn (Collection $day): float => (float) $day->sum('storage_bytes'),
        );

        $values = $series['values'];
        $dates = $series['dates'];

        return [
            (int) ($values[count($values) - 1] - $values[0]),
            (int) Carbon::parse($dates[0])->diffInDays(Carbon::parse($dates[count($dates) - 1])),
        ];
    }

    // ── 4. Are the seats real? ──────────────────────────────────────────────────────────────

    /**
     * Adoption: how many of the seats the portfolio has provisioned are actually used.
     *
     * This is the fact that exists nowhere else in the product. A client paying for forty users
     * where three sign in is a renewal conversation the firm should be having, and until now the
     * data to have it sat in a column nothing wrote.
     *
     * ## The zero-versus-unmeasured problem, and how it is settled
     *
     * `active_users_30d` defaults to `0`, so on its own it cannot distinguish *measured and idle*
     * from *never measured*. Left alone, the day this shipped every live client would have been
     * reported as dormant — a page-wide false alarm on its first morning.
     *
     * The resolution is a consistency check rather than a guess. `last_activity_at` is written by
     * the same job and says when the workspace was last touched at all. A client whose workspace
     * was touched **inside** the 30-day window while its active-seat count reads zero is a
     * contradiction: something happened, so somebody did it. That client is therefore *unmeasured*,
     * excluded from both the rate and the dormant list, and counted openly. Once the job has run
     * with the collector in place the contradiction resolves itself and the count falls to zero.
     *
     * Rule 5 elsewhere: a client with no users at all is `—`, not `0%`. "Nobody has been given a
     * login" and "everybody has one and ignores it" are different facts about a client and must not
     * render the same.
     *
     * @param  Collection<int, Tenant>  $tenants
     * @param  Collection<string, PlatformMetric>  $metrics
     * @return array<string, mixed>
     */
    private static function adoption(Collection $tenants, Collection $metrics, Collection $snapshots): array
    {
        $dormantCutoff = Carbon::now()->subDays(self::DORMANT_AFTER_DAYS);

        $seats = 0;
        $active = 0;
        $measured = 0;
        $unmeasured = 0;
        $dormant = [];
        $bars = [];

        foreach ($tenants as $tenant) {
            $metric = $metrics->get($tenant->getKey());

            if ($metric === null || $metric->refreshed_at === null) {
                $unmeasured++;

                continue;
            }

            $users = (int) $metric->users_count;
            $activeUsers = (int) $metric->active_users_30d;
            $lastActivity = $metric->last_activity_at;

            // The contradiction described above: the workspace was used inside the window, yet no
            // seat registers as active. The figure is not yet collected for this client.
            if ($activeUsers === 0 && $lastActivity !== null && $lastActivity->greaterThanOrEqualTo($dormantCutoff)) {
                $unmeasured++;

                continue;
            }

            $measured++;
            $seats += $users;
            $active += $activeUsers;

            if ($users === 0) {
                // No seats issued. Not adoption of any kind — excluded from the bars, because a
                // bar at 0% would read as a client ignoring a product they cannot log into.
                continue;
            }

            $bars[] = [
                'label' => $tenant->name,
                'slug' => $tenant->slug,
                'meta' => $activeUsers.' of '.$users.($users === 1 ? ' seat' : ' seats'),
                'percent' => (int) round($activeUsers / $users * 100),
                'tone' => match (true) {
                    $activeUsers === 0 => 'danger',
                    $activeUsers / $users < 0.34 => 'warn',
                    default => null,
                },
            ];

            if ($activeUsers === 0 && (bool) $metric->setup_completed) {
                // Only *live* clients can be dormant. A client still onboarding has nobody signing
                // in because it has not started yet — that is the Onboarding pipeline's subject,
                // and reporting it here as neglect would be the same client counted twice.
                $dormant[] = self::client($tenant) + [
                    'users' => $users,
                    'lastActivityAt' => $lastActivity?->toIso8601String(),
                    // Rule 19: calendar days. `last_activity_at` is an instant and `today()` is
                    // midnight, so flooring the instant first is what stops every count being a
                    // day short.
                    'daysQuiet' => $lastActivity === null
                        ? null
                        : (int) $lastActivity->copy()->startOfDay()->diffInDays(Carbon::today()),
                ];
            }
        }

        usort($bars, static fn (array $a, array $b): int => $a['percent'] <=> $b['percent']);
        usort($dormant, static fn (array $a, array $b): int => $b['users'] <=> $a['users']);

        $rate = $seats > 0 ? (int) round($active / $seats * 100) : null;

        return [
            'state' => match (true) {
                $measured === 0 || $seats === 0 => 'idle',
                $dormant !== [] => 'warn',
                default => 'ok',
            },
            'seats' => $seats,
            'active' => $active,
            'rate' => $rate,
            'measured' => $measured,
            'unmeasured' => $unmeasured,
            'windowDays' => self::DORMANT_AFTER_DAYS,
            'card' => PlatformAnalyticsData::card($rate, self::adoptionSeries($snapshots), 'higher-is-better'),
            'dormant' => array_slice($dormant, 0, self::LIST_LIMIT),
            'bars' => $bars,
        ];
    }

    /**
     * Portfolio adoption rate per day, from the history snapshots.
     *
     * A day whose snapshot recorded no seats at all contributes `0.0` rather than being skipped:
     * the series has to stay aligned with its dates for the span to mean anything.
     *
     * @param  Collection<string, Collection<int, PlatformMetricHistory>>  $snapshots
     * @return array{dates: list<string>, values: list<float>}
     */
    private static function adoptionSeries(Collection $snapshots): array
    {
        return PlatformAnalyticsData::seriesFrom(
            $snapshots,
            function (Collection $day): float {
                $seats = (int) $day->sum('users_count');

                return $seats > 0 ? round((float) $day->sum('active_users_30d') / $seats * 100, 1) : 0.0;
            },
        );
    }

    /**
     * The daily snapshots inside the trend window, ascending.
     *
     * @return Collection<int, PlatformMetricHistory>
     */
    private static function history(): Collection
    {
        return PlatformMetricHistory::query()
            ->where('captured_on', '>=', Carbon::today()->subDays(self::TREND_DAYS - 1)->toDateString())
            ->orderBy('captured_on')
            ->get();
    }

    // ── Shared shapes ───────────────────────────────────────────────────────────────────────

    /**
     * The identity every list row on this page carries. `status` travels with it so a suspended
     * client that stopped being rolled up reads as expected rather than as a fault.
     *
     * @return array<string, mixed>
     */
    private static function client(Tenant $tenant): array
    {
        return [
            'id' => $tenant->getKey(),
            'name' => $tenant->name,
            'slug' => $tenant->slug,
            'status' => $tenant->status->value,
        ];
    }

    /** `47 min` · `3 h 10 m` · `2 days` — an age a person reads without doing arithmetic. */
    private static function humanMinutes(int $minutes): string
    {
        if ($minutes < 60) {
            return $minutes.' min';
        }

        if ($minutes < 60 * 24) {
            $hours = intdiv($minutes, 60);
            $rest = $minutes % 60;

            return $rest === 0 ? $hours.' h' : $hours.' h '.$rest.' m';
        }

        $days = intdiv($minutes, 60 * 24);

        return $days.' '.($days === 1 ? 'day' : 'days');
    }

    /** Mirrors `lib/bytes.ts` so the server-side summary line and the client tables agree. */
    private static function humanBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024).' KB';
        }

        return number_format($bytes / (1024 * 1024), 1).' MB';
    }
}
