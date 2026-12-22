<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Support;

use App\Modules\Tenancy\Enums\PlatformRole;
use App\Modules\Tenancy\Enums\TenantStatus;
use App\Modules\Tenancy\Models\Lead;
use App\Modules\Tenancy\Models\PlatformAuditLog;
use App\Modules\Tenancy\Models\PlatformMetric;
use App\Modules\Tenancy\Models\PlatformMetricHistory;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Shapes the Platform Console home from the central rollups: the work queue, four trend cards, the
 * portfolio status mix, the per-org health table, the portfolio trends and the recent activity
 * feed. **Consultant-scoped** (R2): a super admin sees the whole portfolio, a consultant only their
 * assigned orgs. Reads only central tables — no cross-schema UNION (the hourly job denormalized).
 *
 * ## The honesty rule for trends
 *
 * `platform_metrics` holds current state; `platform_metrics_history` holds one snapshot per tenant
 * per day. A sparkline therefore only exists once the job has run on **two or more distinct days**.
 * Where it hasn't, `series` comes back empty and `deltaPct` null — the card then states that it has
 * no history yet instead of drawing a flat line, and `spanDays` always reports the span actually
 * measured rather than the 30 days we asked for. A trend the data cannot support is not drawn.
 *
 * Organization count is the exception: it is derived from `tenants.created_at`, so it is exact from
 * day one and never needs the history table.
 */
final class PlatformAnalyticsData
{
    /** How far back the trend cards and the portfolio charts look. */
    private const TREND_DAYS = 30;

    /** Points in a health-row sparkline — enough to show a direction in a table cell. */
    private const SPARKLINE_POINTS = 8;

    private const GROWTH_MONTHS = 12;

    /**
     * A client still not live this long after onboarding is stalled, not "in progress". Two weeks is
     * the point at which the firm's onboarding call has demonstrably not landed.
     */
    public const STALLED_AFTER_DAYS = 14;

    /**
     * Audit rows fetched for the dashboard feed.
     *
     * Deliberately larger than the six the card shows: the card collapses a run of identical events
     * into one line, so eight raw rows can render as two. Fetching a wider window means six *distinct*
     * events reach the reader — one person clicking into the same client all morning can no longer
     * push a suspension off the card.
     */
    private const FEED_FETCH = 40;

    /**
     * The Console home payload.
     *
     * @return array<string, mixed>
     */
    public static function forUser(PlatformUser $user): array
    {
        [$tenants, $metrics, $history] = self::scope($user);

        $kpis = self::kpis($tenants, $metrics);
        $snapshots = self::snapshots($history);

        return [
            'kpis' => $kpis,
            'cards' => self::cards($tenants, $kpis, $snapshots),
            'statusMix' => self::statusMix($tenants),
            'queue' => self::queue($user, $tenants, $metrics),
            'health' => self::health($tenants, $metrics, $history->groupBy('tenant_id')),
            'trends' => [
                'findings' => self::findingsTrend($snapshots),
                'orgGrowth' => self::orgGrowth($tenants),
                'users' => self::snapshotLine($snapshots, 'users_count', 'Users'),
                'setup' => self::setupTrend($snapshots),
            ],
            'byStandard' => self::byStandard($metrics),
            'onboarding' => self::onboardingSummary($tenants, $metrics),
            // Who is carrying which clients. Another consultant's workload is not a consultant's
            // business, so this is super-admin only and the panel is simply absent otherwise.
            'coverage' => $user->isSuperAdmin() ? self::coverage($tenants, $metrics) : null,
            'activity' => self::recentActivity(self::tenantIds($user), self::FEED_FETCH),
            // How many distinct days the history actually covers — the UI states this, never assumes 30.
            'historyDays' => $snapshots->count(),
            'refreshedAt' => $metrics->max('refreshed_at')?->toIso8601String(),
        ];
    }

    /**
     * The onboarding pipeline: every non-archived client, placed on a stage derived from state the
     * rollup already records. There is no `stage` column and this deliberately does not invent one.
     *
     * @return array<string, mixed>
     */
    public static function pipeline(PlatformUser $user): array
    {
        [$tenants, $metrics] = self::scope($user);

        $rows = $tenants
            ->reject(fn (Tenant $t): bool => $t->status === TenantStatus::Archived)
            ->map(fn (Tenant $t): array => self::pipelineRow($t, $metrics->get($t->getKey())))
            ->sortByDesc('daysSinceOnboarding')
            ->values();

        return [
            'rows' => $rows->all(),
            'stalledAfterDays' => self::STALLED_AFTER_DAYS,
            'refreshedAt' => $metrics->max('refreshed_at')?->toIso8601String(),
        ];
    }

    /**
     * The portfolio activity feed for the dedicated Activity page — the same scoped, append-only
     * stream the dashboard samples, at full depth.
     *
     * @return list<array<string, mixed>>
     */
    public static function activityFeed(PlatformUser $user, int $limit = 100): array
    {
        return self::recentActivity(self::tenantIds($user), $limit);
    }

    // ── Scoping ─────────────────────────────────────────────────────────────────────────────

    /**
     * The consultant's assigned tenant ids, or null for a super admin (= the whole portfolio).
     *
     * @return list<string>|null
     */
    private static function tenantIds(PlatformUser $user): ?array
    {
        return $user->isSuperAdmin() ? null : $user->assignedTenants()->pluck('tenants.id')->all();
    }

    /**
     * Resolve the staff member's slice of the portfolio: the tenants (with their assigned
     * consultants eager-loaded for the health table), their current metrics keyed by tenant id,
     * and the daily history over the trend window, ascending.
     *
     * @return array{0: Collection<int, Tenant>, 1: Collection<string, PlatformMetric>, 2: Collection<int, PlatformMetricHistory>}
     */
    private static function scope(PlatformUser $user): array
    {
        $tenantIds = self::tenantIds($user);

        $tenants = Tenant::query()
            ->with('consultants:id,name')
            ->when($tenantIds !== null, fn ($q) => $q->whereIn('id', $tenantIds))
            ->get();

        $metrics = PlatformMetric::query()
            ->when($tenantIds !== null, fn ($q) => $q->whereIn('tenant_id', $tenantIds))
            ->get()
            ->keyBy('tenant_id');

        $history = PlatformMetricHistory::query()
            ->when($tenantIds !== null, fn ($q) => $q->whereIn('tenant_id', $tenantIds))
            ->where('captured_on', '>=', Carbon::today()->subDays(self::TREND_DAYS))
            ->orderBy('captured_on')
            ->get();

        return [$tenants, $metrics, $history];
    }

    // ── Headline figures ────────────────────────────────────────────────────────────────────

    /**
     * @param  Collection<int, Tenant>  $tenants
     * @param  Collection<string, PlatformMetric>  $metrics
     * @return array<string, int|float|null>
     */
    private static function kpis(Collection $tenants, Collection $metrics): array
    {
        $orgCount = $tenants->count();
        $setupDone = $metrics->filter(fn (PlatformMetric $m): bool => $m->setup_completed)->count();
        $withFindings = $metrics->filter(fn (PlatformMetric $m): bool => ($m->findings_open + $m->findings_closed) > 0);

        return [
            'organizations' => $orgCount,
            'active' => $tenants->where('status', TenantStatus::Active)->count(),
            'suspended' => $tenants->where('status', TenantStatus::Suspended)->count(),
            'archived' => $tenants->where('status', TenantStatus::Archived)->count(),
            'users' => (int) $metrics->sum('users_count'),
            'setupCompletionRate' => $orgCount > 0 ? (int) round($setupDone / $orgCount * 100) : null,
            'setupCompleted' => $setupDone,
            'openFindings' => (int) $metrics->sum('findings_open'),
            'overdueFindings' => (int) $metrics->sum('findings_overdue'),
            'avgClosureRate' => $withFindings->isNotEmpty() ? round((float) $withFindings->avg('closure_rate'), 1) : null,
            'standardsInUse' => $metrics->flatMap(fn (PlatformMetric $m): array => $m->standards_in_use)->unique()->count(),
            // Clients carrying findings — the denominator that makes the portfolio total readable.
            'clientsWithOpenFindings' => $metrics->filter(fn (PlatformMetric $m): bool => $m->findings_open > 0)->count(),
            'clientsWithOverdue' => $metrics->filter(fn (PlatformMetric $m): bool => $m->findings_overdue > 0)->count(),
        ];
    }

    // ── Trend cards ─────────────────────────────────────────────────────────────────────────

    /**
     * The four headline cards, each carrying its own sparkline and change over the measured span.
     *
     * `polarity` is data, not decoration: it tells the client which direction is *good*, so the
     * delta chip can be coloured by meaning rather than by sign. Findings rising is bad; setup
     * completion rising is good. Getting this backwards is the classic dashboard lie.
     *
     * @param  Collection<int, Tenant>  $tenants
     * @param  array<string, int|float|null>  $kpis
     * @param  Collection<string, Collection<int, PlatformMetricHistory>>  $snapshots
     * @return array<string, mixed>
     */
    private static function cards(Collection $tenants, array $kpis, Collection $snapshots): array
    {
        return [
            'organizations' => self::card(
                $kpis['organizations'],
                self::orgSeries($tenants),
                'higher-is-better',
            ),
            // Adoption. It answers a different question from the client count — a portfolio can
            // grow while the seats inside it stay empty — and it was previously only a footnote.
            'users' => self::card(
                $kpis['users'],
                self::seriesFrom($snapshots, fn (Collection $day): float => (float) $day->sum('users_count')),
                'higher-is-better',
            ),
            'openFindings' => self::card(
                $kpis['openFindings'],
                self::seriesFrom($snapshots, fn (Collection $day): float => (float) $day->sum('findings_open')),
                'lower-is-better',
            ),
            'overdueFindings' => self::card(
                $kpis['overdueFindings'],
                self::seriesFrom($snapshots, fn (Collection $day): float => (float) $day->sum('findings_overdue')),
                'lower-is-better',
            ),
            'setupRate' => self::card(
                $kpis['setupCompletionRate'],
                self::seriesFrom($snapshots, function (Collection $day): float {
                    $total = $day->count();

                    return $total > 0
                        ? round($day->filter(fn (PlatformMetricHistory $h): bool => $h->setup_completed)->count() / $total * 100, 1)
                        : 0.0;
                }),
                'higher-is-better',
            ),
        ];
    }

    /**
     * One card: the live headline figure, the measured series behind it, and the change from the
     * oldest measured point to now.
     *
     * Public (with {@see seriesFrom} and {@see snapshots}) so every Console page that draws a trend
     * draws it through the same rules — an unmeasurable trend comes back as an empty series, and
     * `spanDays` reports the span actually covered. A second copy of this method elsewhere is a
     * second place for those rules to drift out of agreement.
     *
     * The delta compares the **current** figure against the oldest point in the window, not the
     * newest history row — the headline and the delta must describe the same instant, and the
     * hourly rollup may not have run yet today.
     *
     * @param  array{dates: list<string>, values: list<float>}  $series
     * @return array<string, mixed>
     */
    public static function card(int|float|null $value, array $series, string $polarity): array
    {
        $values = $series['values'];
        $dates = $series['dates'];
        $measured = count($values) >= 2 && $value !== null;

        $first = $measured ? $values[0] : null;
        $deltaAbs = $measured ? round($value - $first, 1) : null;
        $deltaPct = ($deltaAbs !== null && $first > 0) ? round($deltaAbs / $first * 100, 1) : null;

        return [
            'value' => $value,
            'polarity' => $polarity,
            // An unmeasurable trend is an empty series, never a fabricated flat line.
            'series' => $measured ? $values : [],
            'deltaAbs' => $deltaAbs,
            'deltaPct' => $deltaPct,
            'spanDays' => $measured
                ? (int) Carbon::parse($dates[0])->diffInDays(Carbon::parse($dates[count($dates) - 1]))
                : null,
        ];
    }

    /**
     * Cumulative organization count per day across the trend window, from `tenants.created_at`.
     * Exact from day one — this is the one card that never depends on the history table.
     *
     * @param  Collection<int, Tenant>  $tenants
     * @return array{dates: list<string>, values: list<float>}
     */
    private static function orgSeries(Collection $tenants): array
    {
        $start = Carbon::today()->subDays(self::TREND_DAYS - 1);
        $createdByDay = $tenants->groupBy(fn (Tenant $t): string => $t->created_at?->toDateString() ?? '');
        $running = (float) $tenants->filter(
            fn (Tenant $t): bool => $t->created_at !== null && $t->created_at->lt($start),
        )->count();

        $dates = [];
        $values = [];
        for ($day = 0; $day < self::TREND_DAYS; $day++) {
            $date = $start->copy()->addDays($day)->toDateString();
            $running += $createdByDay->get($date)?->count() ?? 0;
            $dates[] = $date;
            $values[] = $running;
        }

        return ['dates' => $dates, 'values' => $values];
    }

    /**
     * Reduce each day's snapshot rows to one number.
     *
     * @param  Collection<string, Collection<int, PlatformMetricHistory>>  $snapshots
     * @param  callable(Collection<int, PlatformMetricHistory>): float  $reducer
     * @return array{dates: list<string>, values: list<float>}
     */
    public static function seriesFrom(Collection $snapshots, callable $reducer): array
    {
        return [
            'dates' => $snapshots->keys()->all(),
            'values' => $snapshots->map($reducer)->values()->all(),
        ];
    }

    /**
     * The history grouped by capture date, ascending — the shared basis for every trend on the page,
     * grouped once rather than per chart.
     *
     * @param  Collection<int, PlatformMetricHistory>  $history
     * @return Collection<string, Collection<int, PlatformMetricHistory>>
     */
    public static function snapshots(Collection $history): Collection
    {
        return $history
            ->groupBy(fn (PlatformMetricHistory $h): string => $h->captured_on->toDateString())
            ->sortKeys();
    }

    // ── Portfolio status ────────────────────────────────────────────────────────────────────

    /**
     * The account-state mix as one proportional bar. Three counts in three separate tiles cannot
     * show proportion; one bar can, in a third of the space.
     *
     * @param  Collection<int, Tenant>  $tenants
     * @return list<array<string, mixed>>
     */
    private static function statusMix(Collection $tenants): array
    {
        $total = $tenants->count();

        return Collection::make([
            ['key' => 'active', 'label' => 'Active'],
            ['key' => 'suspended', 'label' => 'Suspended'],
            ['key' => 'archived', 'label' => 'Archived'],
        ])
            ->map(function (array $segment) use ($tenants, $total): array {
                $count = $tenants->where('status', TenantStatus::from($segment['key']))->count();

                return [...$segment, 'count' => $count, 'percent' => $total > 0 ? round($count / $total * 100, 1) : 0.0];
            })
            ->filter(fn (array $segment): bool => $segment['count'] > 0)
            ->values()
            ->all();
    }

    // ── Work queue ──────────────────────────────────────────────────────────────────────────

    /**
     * What needs a human today, in the order it should be dealt with. Every entry is a real count of
     * real records and links to the view that lists them — a number nobody can act on does not
     * belong here (that is what the trend cards are for). Entries at zero are dropped, so an empty
     * queue means the portfolio is genuinely clear.
     *
     * @param  Collection<int, Tenant>  $tenants
     * @param  Collection<string, PlatformMetric>  $metrics
     * @return list<array<string, mixed>>
     */
    private static function queue(PlatformUser $user, Collection $tenants, Collection $metrics): array
    {
        $live = $tenants->reject(fn (Tenant $t): bool => $t->status === TenantStatus::Archived);

        $suspended = $tenants->where('status', TenantStatus::Suspended)->count();

        // Derived through the same helper the pipeline uses, so this count and the cards it links
        // to can never disagree about who is stalled.
        $stalled = $live->filter(fn (Tenant $t): bool => self::isStalled(
            $t,
            $metrics->get($t->getKey())?->setup_completed ?? false,
        ))->count();

        $awaitingAdmin = $live->filter(
            fn (Tenant $t): bool => ($metrics->get($t->getKey())?->users_count) === 0,
        )->count();

        // Only meaningful for a super admin: a consultant's scope is, by definition, covered.
        $uncovered = $user->isSuperAdmin()
            ? $live->filter(fn (Tenant $t): bool => $t->consultants->isEmpty())->count()
            : 0;

        $overdue = (int) $metrics->sum('findings_overdue');
        $overdueClients = $metrics->filter(fn (PlatformMetric $m): bool => $m->findings_overdue > 0)->count();

        $newLeads = $user->isSuperAdmin() ? Lead::query()->new()->count() : 0;

        $items = [
            [
                'key' => 'suspended',
                'count' => $suspended,
                'label' => $suspended === 1 ? 'suspended account' : 'suspended accounts',
                'detail' => 'every user is locked out',
                'tone' => 'danger',
                'href' => '/organizations',
            ],
            [
                'key' => 'overdue',
                'count' => $overdue,
                'label' => $overdue === 1 ? 'overdue finding' : 'overdue findings',
                'detail' => $overdueClients === 1 ? 'in 1 client' : "across {$overdueClients} clients",
                'tone' => 'danger',
                'href' => '/organizations',
            ],
            [
                'key' => 'stalled',
                'count' => $stalled,
                'label' => $stalled === 1 ? 'client stalled in setup' : 'clients stalled in setup',
                'detail' => 'onboarded over '.self::STALLED_AFTER_DAYS.' days ago',
                'tone' => 'warn',
                'href' => '/onboarding',
            ],
            [
                'key' => 'awaiting_admin',
                'count' => $awaitingAdmin,
                'label' => $awaitingAdmin === 1 ? 'workspace with no users' : 'workspaces with no users',
                'detail' => 'nobody can sign in yet',
                'tone' => 'warn',
                'href' => '/onboarding',
            ],
            [
                'key' => 'uncovered',
                'count' => $uncovered,
                'label' => $uncovered === 1 ? 'client without a consultant' : 'clients without a consultant',
                'detail' => 'nobody is assigned to advise them',
                'tone' => 'warn',
                'href' => '/organizations',
            ],
            [
                'key' => 'leads',
                'count' => $newLeads,
                'label' => $newLeads === 1 ? 'new enquiry' : 'new enquiries',
                'detail' => 'awaiting follow-up',
                'tone' => 'info',
                'href' => '/leads',
            ],
        ];

        return array_values(array_filter($items, static fn (array $item): bool => $item['count'] > 0));
    }

    // ── Health table ────────────────────────────────────────────────────────────────────────

    /**
     * One row per client: what a consultant needs before deciding who to call. Alphabetical, so the
     * default order is stable; the table sorts client-side from there.
     *
     * @param  Collection<int, Tenant>  $tenants
     * @param  Collection<string, PlatformMetric>  $metrics
     * @param  Collection<string, Collection<int, PlatformMetricHistory>>  $historyByTenant
     * @return list<array<string, mixed>>
     */
    private static function health(Collection $tenants, Collection $metrics, Collection $historyByTenant): array
    {
        return $tenants->sortBy('name')->map(function (Tenant $t) use ($metrics, $historyByTenant): array {
            $metric = $metrics->get($t->getKey());
            $spark = ($historyByTenant->get($t->getKey()) ?? Collection::make())
                ->sortBy('captured_on')
                ->pluck('users_count')
                ->slice(-self::SPARKLINE_POINTS)
                ->map(fn ($v): int => (int) $v)
                ->values()->all();

            return [
                'id' => $t->getKey(),
                'name' => $t->name,
                'slug' => $t->slug,
                'status' => $t->status->value,
                'users' => (int) ($metric->users_count ?? 0),
                'openFindings' => (int) ($metric->findings_open ?? 0),
                'overdueFindings' => (int) ($metric->findings_overdue ?? 0),
                'closureRate' => $metric === null ? null : round((float) $metric->closure_rate, 1),
                'setupCompleted' => (bool) ($metric->setup_completed ?? false),
                'standards' => $metric->standards_in_use ?? [],
                'consultants' => $t->consultants->pluck('name')->all(),
                'lastActivity' => $metric?->last_activity_at?->toIso8601String(),
                'onboardedAt' => $t->created_at?->toIso8601String(),
                // Fewer than two points is no measurable direction — the row shows an em dash.
                'sparkline' => count($spark) >= 2 ? $spark : [],
            ];
        })->values()->all();
    }

    // ── Onboarding pipeline ─────────────────────────────────────────────────────────────────

    /**
     * Place one client on the pipeline, using only state the platform genuinely records.
     *
     * `daysSinceOnboarding` is exactly that — days since `created_at`. It is deliberately **not**
     * called "days in this stage": nothing timestamps a stage transition, and inventing one would
     * put a precise-looking number on a guess.
     *
     * @return array<string, mixed>
     */
    /**
     * The stage a client has reached, from state the rollup already records.
     *
     * The single definition behind the pipeline board and the dashboard's onboarding summary, so
     * the counts on the Console home always match the columns the reader lands on.
     */
    private static function stageOf(?PlatformMetric $metric): string
    {
        return match (true) {
            // No rollup row at all: the hourly job has never seen this tenant, so its schema is
            // still being provisioned — or provisioning failed and nobody noticed.
            $metric === null => 'provisioning',
            $metric->setup_completed => 'live',
            $metric->users_count === 0 => 'awaiting_admin',
            default => 'building',
        };
    }

    /**
     * Where the portfolio sits on the onboarding path, for the Console home's summary card.
     * Counts only — the board itself is a page away.
     *
     * @param  Collection<int, Tenant>  $tenants
     * @param  Collection<string, PlatformMetric>  $metrics
     * @return array<string, mixed>
     */
    private static function onboardingSummary(Collection $tenants, Collection $metrics): array
    {
        $live = $tenants->reject(fn (Tenant $t): bool => $t->status === TenantStatus::Archived);

        $stages = ['provisioning' => 0, 'awaiting_admin' => 0, 'building' => 0, 'live' => 0];
        $stalled = 0;
        $oldestStalledDays = null;

        foreach ($live as $tenant) {
            $metric = $metrics->get($tenant->getKey());
            $stages[self::stageOf($metric)]++;

            if (self::isStalled($tenant, $metric->setup_completed ?? false)) {
                $stalled++;
                $days = self::daysSinceOnboarding($tenant);
                $oldestStalledDays = max($oldestStalledDays ?? 0, $days ?? 0);
            }
        }

        return [
            'stages' => $stages,
            'stalled' => $stalled,
            // The single most useful number here: not how many are stuck, but how long the worst
            // one has been stuck.
            'oldestStalledDays' => $oldestStalledDays,
            'stalledAfterDays' => self::STALLED_AFTER_DAYS,
        ];
    }

    /**
     * Who is carrying which clients, and who is carrying nobody.
     *
     * Built from the tenants already loaded (with `consultants` eager-loaded) plus one query for
     * the roster — the roster is needed because a consultant with **zero** clients cannot appear
     * in a list derived from assignments, and an idle consultant is exactly what this panel is for.
     *
     * @param  Collection<int, Tenant>  $tenants
     * @param  Collection<string, PlatformMetric>  $metrics
     * @return array<string, mixed>
     */
    private static function coverage(Collection $tenants, Collection $metrics): array
    {
        $live = $tenants->reject(fn (Tenant $t): bool => $t->status === TenantStatus::Archived);

        /** @var array<int, array{clients: int, openFindings: int}> $load */
        $load = [];
        $unassigned = 0;

        foreach ($live as $tenant) {
            if ($tenant->consultants->isEmpty()) {
                $unassigned++;

                continue;
            }

            $open = (int) ($metrics->get($tenant->getKey())?->findings_open ?? 0);

            foreach ($tenant->consultants as $consultant) {
                $load[$consultant->id] ??= ['clients' => 0, 'openFindings' => 0];
                $load[$consultant->id]['clients']++;
                $load[$consultant->id]['openFindings'] += $open;
            }
        }

        $roster = PlatformUser::query()
            ->where('role', PlatformRole::Consultant)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $consultants = $roster
            ->map(fn (PlatformUser $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'clients' => $load[$c->id]['clients'] ?? 0,
                'openFindings' => $load[$c->id]['openFindings'] ?? 0,
            ])
            // Busiest first; an idle consultant sorts to the bottom where the "available" read is.
            ->sortByDesc('clients')
            ->values()
            ->all();

        return [
            'consultants' => $consultants,
            'unassignedClients' => $unassigned,
            'busiest' => $consultants === [] ? null : max(array_column($consultants, 'clients')),
        ];
    }

    private static function pipelineRow(Tenant $tenant, ?PlatformMetric $metric): array
    {
        $days = self::daysSinceOnboarding($tenant);
        $stage = self::stageOf($metric);

        return [
            'id' => $tenant->getKey(),
            'name' => $tenant->name,
            'slug' => $tenant->slug,
            'status' => $tenant->status->value,
            'stage' => $stage,
            'users' => (int) ($metric->users_count ?? 0),
            'standards' => $metric->standards_in_use ?? [],
            'primaryStandard' => $tenant->primary_standard,
            'openFindings' => (int) ($metric->findings_open ?? 0),
            'onboardedAt' => $tenant->created_at?->toIso8601String(),
            'daysSinceOnboarding' => $days,
            'lastActivity' => $metric?->last_activity_at?->toIso8601String(),
            'consultants' => $tenant->consultants->pluck('name')->all(),
            'stalled' => self::isStalled($tenant, $metric->setup_completed ?? false),
        ];
    }

    /**
     * Whole **calendar** days between onboarding and today, or null if the tenant has no
     * `created_at`.
     *
     * Counting from the instant rather than the day is an off-by-one waiting to happen:
     * `created_at` is a timestamp and `today()` is midnight, so a client onboarded 30 days ago at
     * 16:30 is 29 days and 7 hours old and truncates to 29. Reported to a human as "29d since
     * onboarding" that is simply wrong, and it would also delay every stall flag by a day.
     */
    private static function daysSinceOnboarding(Tenant $tenant): ?int
    {
        return $tenant->created_at === null
            ? null
            : (int) $tenant->created_at->copy()->startOfDay()->diffInDays(Carbon::today());
    }

    /**
     * A client that has not gone live within the threshold. The single definition behind both the
     * pipeline's stalled cards and the dashboard queue's stalled count, so the number in the queue
     * always matches the cards it links to.
     */
    private static function isStalled(Tenant $tenant, bool $setupCompleted): bool
    {
        if ($setupCompleted || $tenant->status === TenantStatus::Archived) {
            return false;
        }

        $days = self::daysSinceOnboarding($tenant);

        return $days !== null && $days >= self::STALLED_AFTER_DAYS;
    }

    // ── Portfolio charts ────────────────────────────────────────────────────────────────────

    /**
     * Cumulative org count per month (last 12), from `tenants.created_at` — works from day one.
     *
     * @param  Collection<int, Tenant>  $tenants
     * @return array<string, mixed>
     */
    private static function orgGrowth(Collection $tenants): array
    {
        /** @var Collection<int, Carbon> $months */
        $months = Collection::make(range(self::GROWTH_MONTHS - 1, 0))
            ->map(fn (int $i): Carbon => Carbon::today()->startOfMonth()->subMonths($i));
        $keys = $months->map(fn (Carbon $m): string => $m->format('Y-m'));

        $createdByMonth = $tenants->groupBy(fn (Tenant $t): string => $t->created_at?->format('Y-m') ?? '');
        $running = $tenants->filter(
            fn (Tenant $t): bool => $t->created_at !== null && $t->created_at->lt($months->first()),
        )->count();

        $data = [];
        foreach ($keys as $key) {
            $running += $createdByMonth->get($key)?->count() ?? 0;
            $data[] = $running;
        }

        return [
            'type' => 'line',
            'format' => 'number',
            'categories' => $keys->all(),
            'series' => [['name' => 'Organizations', 'data' => $data]],
        ];
    }

    /**
     * Sum one snapshot column per day as a single-series line — null until two days exist.
     *
     * @param  Collection<string, Collection<int, PlatformMetricHistory>>  $snapshots
     * @return array<string, mixed>|null
     */
    private static function snapshotLine(Collection $snapshots, string $column, string $name): ?array
    {
        if ($snapshots->count() < 2) {
            return null;
        }

        return [
            'type' => 'line',
            'format' => 'number',
            'categories' => $snapshots->keys()->all(),
            'series' => [[
                'name' => $name,
                'data' => $snapshots->map(fn (Collection $day): int => (int) $day->sum($column))->values()->all(),
            ]],
        ];
    }

    /**
     * Portfolio findings open vs. closed per day — null until two days exist.
     *
     * @param  Collection<string, Collection<int, PlatformMetricHistory>>  $snapshots
     * @return array<string, mixed>|null
     */
    private static function findingsTrend(Collection $snapshots): ?array
    {
        if ($snapshots->count() < 2) {
            return null;
        }

        return [
            'type' => 'line',
            'format' => 'number',
            'categories' => $snapshots->keys()->all(),
            'series' => [
                ['name' => 'Open', 'data' => $snapshots->map(fn (Collection $d): int => (int) $d->sum('findings_open'))->values()->all()],
                ['name' => 'Closed', 'data' => $snapshots->map(fn (Collection $d): int => (int) $d->sum('findings_closed'))->values()->all()],
            ],
        ];
    }

    /**
     * Share of clients that have finished setup, per day — null until two days exist.
     *
     * @param  Collection<string, Collection<int, PlatformMetricHistory>>  $snapshots
     * @return array<string, mixed>|null
     */
    private static function setupTrend(Collection $snapshots): ?array
    {
        if ($snapshots->count() < 2) {
            return null;
        }

        return [
            'type' => 'line',
            'format' => 'percentage',
            'categories' => $snapshots->keys()->all(),
            'series' => [[
                'name' => 'Setup complete',
                'data' => $snapshots->map(function (Collection $day): int {
                    $total = $day->count();

                    return $total > 0
                        ? (int) round($day->filter(fn (PlatformMetricHistory $h): bool => $h->setup_completed)->count() / $total * 100)
                        : 0;
                })->values()->all(),
            ]],
        ];
    }

    /**
     * Which management systems the clients run. One organization is counted once per system it has
     * activated, so the shares are of organizations, not of activations.
     *
     * @param  Collection<string, PlatformMetric>  $metrics
     * @return list<array<string, mixed>>
     */
    private static function byStandard(Collection $metrics): array
    {
        $orgCount = $metrics->count();

        return $metrics
            ->flatMap(fn (PlatformMetric $m): array => $m->standards_in_use)
            ->countBy()
            ->sortDesc()
            ->map(fn (int $count, string $label): array => [
                'label' => $label,
                'count' => $count,
                'percent' => $orgCount > 0 ? (int) round($count / $orgCount * 100) : 0,
            ])
            ->values()
            ->all();
    }

    // ── Activity ────────────────────────────────────────────────────────────────────────────

    /**
     * @param  list<string>|null  $tenantIds
     * @return list<array<string, mixed>>
     */
    private static function recentActivity(?array $tenantIds, int $limit): array
    {
        return PlatformAuditLog::query()
            ->with(['platformUser:id,name', 'tenant:id,name,slug'])
            ->when($tenantIds !== null, fn ($q) => $q->whereIn('tenant_id', $tenantIds))
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (PlatformAuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action->value,
                'actor' => $log->platformUser?->name,
                'tenant' => $log->tenant?->name,
                // The org's slug so the row can link straight to the profile, and the recorded
                // context (a suspension reason, the consultant named in an assignment) so the
                // reader sees *what* changed. Both are on the eager-loaded row — no extra query.
                // `ip_address` is a separate column and stays out of the payload.
                'tenantSlug' => $log->tenant?->slug,
                'properties' => $log->properties,
                'createdAt' => $log->created_at?->toIso8601String(),
            ])
            ->all();
    }
}
