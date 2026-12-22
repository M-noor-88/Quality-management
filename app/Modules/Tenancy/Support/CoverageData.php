<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Support;

use App\Modules\Tenancy\Enums\PlatformAuditAction;
use App\Modules\Tenancy\Enums\PlatformRole;
use App\Modules\Tenancy\Enums\TenantStatus;
use App\Modules\Tenancy\Models\PlatformAuditLog;
use App\Modules\Tenancy\Models\PlatformMetric;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Shapes the Coverage page: **is every client actually being served, and can the roster absorb it?**
 *
 * The dashboard's Coverage card answers "how many clients does each consultant have". That is a
 * headcount, and a headcount hides the two ways a practice actually fails:
 *
 *  1. a client is **assigned to someone who has not opened it in weeks** — a name on a spreadsheet
 *     rather than a service; and
 *  2. a consultant's book looks fine by client count while the work inside it does not fit in a
 *     week — three onboarding clients cost far more than six settled ones.
 *
 * Both are answerable from central data alone.
 *
 * ## Where "last contact" comes from
 *
 * `platform_audit_logs` has recorded every staff entry into a client since Sprint 17 (R3.1):
 * `visited_dashboard` when someone opens the client's workspace, `opened_consultation` when a
 * consultant opens the read-only consultation view. Nothing reads it except the activity feed. One
 * grouped `MAX(created_at)` over those two actions turns it into a contact history.
 *
 * Contact is deliberately counted **per assigned consultant**, not per staff member. A super
 * admin glancing at a client is not service delivery, and counting it would let a spot-check mask
 * the neglect this page exists to surface.
 *
 * ## What counts as silent
 *
 * A client is silent when nobody assigned to it has opened it inside its window:
 *
 *  - still onboarding → **14 days** ({@see PlatformAnalyticsData::STALLED_AFTER_DAYS}); the same
 *    two-week bar the onboarding pipeline already uses, because an onboarding client going quiet is
 *    precisely the failure that page flags;
 *  - live on its system → **30 days**; a settled client needs a monthly touch, not a weekly one.
 *
 * The clock starts at the **earliest assignment**, never at the client's creation: you cannot be
 * late on a client handed over yesterday, but adding a second consultant to a client neglected for
 * six months must not reset it either. A client assigned more recently than its own window can
 * therefore never read as silent, even with no visits at all.
 *
 * Archived clients are excluded everywhere — nobody is expected to serve a closed account.
 *
 * Reads central tables only; no cross-schema query. Consultant-scoped (R2) like every other Console
 * read, though the page itself is super-admin only: another consultant's workload is not a
 * consultant's business.
 */
final class CoverageData
{
    /** A live client should be opened by its consultant at least this often. */
    public const SILENT_AFTER_DAYS = 30;

    /** Rows of assignment history shown at the foot of the page. */
    private const ASSIGNMENT_FEED = 12;

    /**
     * The Coverage payload.
     *
     * @return array<string, mixed>
     */
    public static function forUser(PlatformUser $user): array
    {
        $tenantIds = $user->isSuperAdmin()
            ? null
            : $user->assignedTenants()->pluck('tenants.id')->all();

        $tenants = Tenant::query()
            ->with(['consultants' => fn ($q) => $q->select('platform_users.id', 'name')->withPivot('created_at')])
            ->when($tenantIds !== null, fn ($q) => $q->whereIn('id', $tenantIds))
            ->get()
            ->reject(fn (Tenant $t): bool => $t->status === TenantStatus::Archived)
            ->values();

        $metrics = PlatformMetric::query()
            ->when($tenantIds !== null, fn ($q) => $q->whereIn('tenant_id', $tenantIds))
            ->get()
            ->keyBy('tenant_id');

        $contact = self::contactHistory($tenants->pluck('id')->all());

        /** @var Collection<int, array<string, mixed>> $clients */
        $clients = $tenants
            ->map(fn (Tenant $t): array => self::client($t, $metrics->get($t->getKey()), $contact))
            ->values();

        $uncovered = $clients->where('coverage', 'uncovered')->sortByDesc('daysSinceOnboarding')->values();
        $silent = $clients->where('coverage', 'at_risk')->sortByDesc('daysSilent')->values();
        $covered = $clients->where('coverage', 'covered');

        $roster = self::rosterLoad($clients);
        $idle = array_values(array_filter($roster, static fn (array $row): bool => $row['clients'] === 0));

        return [
            'summary' => [
                'clients' => $clients->count(),
                'covered' => $covered->count(),
                'atRisk' => $silent->count(),
                'uncovered' => $uncovered->count(),
                'consultants' => count($roster),
                'idle' => count($idle),
            ],
            'segments' => self::segments($covered->count(), $silent->count(), $uncovered->count()),
            'uncovered' => $uncovered->all(),
            'silent' => $silent->all(),
            'roster' => $roster,
            'load' => self::loadBars($roster),
            'standards' => self::standards($tenants, $metrics),
            'assignments' => self::assignmentFeed($tenantIds),
            'thresholds' => [
                'live' => self::SILENT_AFTER_DAYS,
                'onboarding' => PlatformAnalyticsData::STALLED_AFTER_DAYS,
            ],
            'refreshedAt' => $metrics->max('refreshed_at')?->toIso8601String(),
        ];
    }

    // ── Contact history ─────────────────────────────────────────────────────────────────────

    /**
     * The newest contact per (tenant, consultant) pair.
     *
     * One grouped read over the two "someone opened this client" actions. Keyed
     * `"{tenantId}:{platformUserId}"` so both the per-client and the per-consultant lookups are
     * O(1) against the same array.
     *
     * @param  list<string>  $tenantIds
     * @return array<string, Carbon>
     */
    private static function contactHistory(array $tenantIds): array
    {
        if ($tenantIds === []) {
            return [];
        }

        $rows = DB::connection('pgsql')->table('platform_audit_logs')
            ->select('tenant_id', 'platform_user_id', DB::raw('max(created_at) as last_at'))
            ->whereIn('tenant_id', $tenantIds)
            ->whereNotNull('platform_user_id')
            ->whereIn('action', [
                PlatformAuditAction::VisitedDashboard->value,
                PlatformAuditAction::OpenedConsultation->value,
            ])
            ->groupBy('tenant_id', 'platform_user_id')
            ->get();

        $history = [];
        foreach ($rows as $row) {
            $history[$row->tenant_id.':'.$row->platform_user_id] = Carbon::parse($row->last_at);
        }

        return $history;
    }

    // ── Clients ─────────────────────────────────────────────────────────────────────────────

    /**
     * One client's coverage state, with a per-owner breakdown the roster table reuses.
     *
     * @param  array<string, Carbon>  $contact
     * @return array<string, mixed>
     */
    private static function client(Tenant $tenant, ?PlatformMetric $metric, array $contact): array
    {
        $onboarding = ! (bool) ($metric->setup_completed ?? false);
        $window = $onboarding ? PlatformAnalyticsData::STALLED_AFTER_DAYS : self::SILENT_AFTER_DAYS;

        $owners = [];
        $lastContact = null;
        $assignedSince = null;

        foreach ($tenant->consultants as $consultant) {
            $seen = $contact[$tenant->getKey().':'.$consultant->id] ?? null;
            $assigned = self::pivotDate($consultant);

            $owners[] = [
                'id' => $consultant->id,
                'name' => $consultant->name,
                'lastContactAt' => $seen?->toIso8601String(),
                // How long *this* consultant has left *this* client alone, measured from whichever
                // is later: their own last visit, or the day it was handed to them.
                'daysSilent' => self::daysSince(self::latest($seen, $assigned)),
            ];

            if ($seen !== null && ($lastContact === null || $seen->greaterThan($lastContact))) {
                $lastContact = $seen;
            }

            // The EARLIEST assignment starts the clock. Adding a second consultant to a client
            // nobody has opened in six months must not reset that six months to zero.
            if ($assigned !== null && ($assignedSince === null || $assigned->lessThan($assignedSince))) {
                $assignedSince = $assigned;
            }
        }

        // The client is served if *anyone* assigned to it showed up, so the clock runs from the
        // most recent contact by any owner — floored at the earliest assignment.
        $daysSilent = self::daysSince(self::latest($lastContact, $assignedSince));

        $coverage = match (true) {
            $owners === [] => 'uncovered',
            $daysSilent !== null && $daysSilent > $window => 'at_risk',
            default => 'covered',
        };

        return [
            'id' => $tenant->getKey(),
            'name' => $tenant->name,
            'slug' => $tenant->slug,
            'status' => $tenant->status->value,
            'primaryStandard' => $tenant->primary_standard,
            'setupCompleted' => ! $onboarding,
            'coverage' => $coverage,
            'owners' => $owners,
            'window' => $window,
            'daysSilent' => $daysSilent,
            'lastContactAt' => $lastContact?->toIso8601String(),
            'assignedSince' => $assignedSince?->toIso8601String(),
            // The client's own pulse, from the rollup — "nobody is serving them" and "they stopped
            // showing up" are different failures and must not render the same.
            'lastActivityAt' => $metric?->last_activity_at?->toIso8601String(),
            'daysSinceOnboarding' => self::daysSince($tenant->created_at),
            'openFindings' => (int) ($metric->findings_open ?? 0),
            'overdueFindings' => (int) ($metric->findings_overdue ?? 0),
            'users' => (int) ($metric->users_count ?? 0),
        ];
    }

    /**
     * The three-way coverage split as proportional segments. Rendered as one bar: covered, at risk
     * and uncovered are not three facts, they are one distribution of the same portfolio.
     *
     * @return list<array<string, mixed>>
     */
    private static function segments(int $covered, int $atRisk, int $uncovered): array
    {
        return [
            ['key' => 'covered', 'label' => 'Covered', 'count' => $covered, 'tone' => 'ok'],
            ['key' => 'at_risk', 'label' => 'At risk', 'count' => $atRisk, 'tone' => 'warn'],
            ['key' => 'uncovered', 'label' => 'Uncovered', 'count' => $uncovered, 'tone' => 'danger'],
        ];
    }

    // ── Roster ──────────────────────────────────────────────────────────────────────────────

    /**
     * What each consultant is actually carrying.
     *
     * Built by walking the clients rather than the assignments, so every figure is the one the
     * lists above already showed — the roster cannot disagree with the gaps. The roster itself is
     * queried in full, because a consultant carrying **zero** clients cannot appear in a list built
     * from assignments, and spare capacity is half of what this page is for.
     *
     * @param  Collection<int, array<string, mixed>>  $clients
     * @return list<array<string, mixed>>
     */
    private static function rosterLoad(Collection $clients): array
    {
        $roster = PlatformUser::query()
            ->where('role', PlatformRole::Consultant)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        /** @var array<int, array<string, mixed>> $rows */
        $rows = [];
        foreach ($roster as $consultant) {
            $rows[$consultant->id] = [
                'id' => $consultant->id,
                'name' => $consultant->name,
                'clients' => 0,
                'onboarding' => 0,
                'live' => 0,
                'openFindings' => 0,
                'overdueFindings' => 0,
                'silentClients' => 0,
                'oldestSilentDays' => null,
                'lastContactAt' => null,
            ];
        }

        foreach ($clients as $client) {
            foreach ($client['owners'] as $owner) {
                // An assignment can outlive a deactivated consultant; that client still shows in
                // the gaps above, but a deactivated seat does not belong on a capacity roster.
                if (! isset($rows[$owner['id']])) {
                    continue;
                }

                $row = &$rows[$owner['id']];
                $row['clients']++;
                $client['setupCompleted'] ? $row['live']++ : $row['onboarding']++;
                $row['openFindings'] += $client['openFindings'];
                $row['overdueFindings'] += $client['overdueFindings'];

                $days = $owner['daysSilent'];
                if ($days !== null && $days > $client['window']) {
                    $row['silentClients']++;
                }
                if ($days !== null && ($row['oldestSilentDays'] === null || $days > $row['oldestSilentDays'])) {
                    $row['oldestSilentDays'] = $days;
                }

                $seen = $owner['lastContactAt'];
                if ($seen !== null && ($row['lastContactAt'] === null || $seen > $row['lastContactAt'])) {
                    $row['lastContactAt'] = $seen;
                }
                unset($row);
            }
        }

        $rows = array_values($rows);

        // Busiest first; an idle consultant sorts to the bottom, where the "available" read is.
        usort($rows, static fn (array $a, array $b): int => [$b['clients'], $b['openFindings']] <=> [$a['clients'], $a['openFindings']]);

        return $rows;
    }

    /**
     * Load as bars — of **open findings carried**, not client count.
     *
     * Client count is already a column in the table beside it, and it is the misleading number:
     * the work inside a book is what decides whether it fits in a week.
     *
     * @param  list<array<string, mixed>>  $roster
     * @return list<array<string, mixed>>
     */
    private static function loadBars(array $roster): array
    {
        $busiest = 0;
        foreach ($roster as $row) {
            $busiest = max($busiest, (int) $row['openFindings']);
        }

        $bars = [];
        foreach ($roster as $row) {
            $findings = (int) $row['openFindings'];
            $clients = (int) $row['clients'];

            $bars[] = [
                'label' => $row['name'],
                'meta' => $clients === 0
                    ? 'available'
                    : $findings.' open · '.$clients.' '.($clients === 1 ? 'client' : 'clients'),
                'percent' => $busiest === 0 ? 0 : (int) round($findings / $busiest * 100),
                'tone' => $row['silentClients'] > 0 ? 'warn' : null,
            ];
        }

        return $bars;
    }

    // ── Practice capability ─────────────────────────────────────────────────────────────────

    /**
     * Which standards the portfolio runs, and how many consultants are assigned to at least one
     * client running each.
     *
     * The consultant figure is **assignment, not credential** — nothing in the system records who
     * is certified in what, and this does not pretend otherwise. It still answers the question that
     * matters: if nine clients run ISO 45001 and one consultant has ever been assigned to a 45001
     * client, the firm has a single point of failure it should know about.
     *
     * @param  Collection<int, Tenant>  $tenants
     * @param  Collection<string, PlatformMetric>  $metrics
     * @return list<array<string, mixed>>
     */
    private static function standards(Collection $tenants, Collection $metrics): array
    {
        /** @var array<string, array{clients: int, consultants: array<int, true>}> $byCode */
        $byCode = [];

        foreach ($tenants as $tenant) {
            $codes = $metrics->get($tenant->getKey())?->standards_in_use ?? [];

            // Before the first rollup a client has no recorded standards; fall back to the one
            // chosen at onboarding so a brand-new client is not invisible here.
            if ($codes === [] && $tenant->primary_standard !== null) {
                $codes = [$tenant->primary_standard];
            }

            foreach ($codes as $code) {
                $byCode[$code] ??= ['clients' => 0, 'consultants' => []];
                $byCode[$code]['clients']++;

                foreach ($tenant->consultants as $consultant) {
                    $byCode[$code]['consultants'][$consultant->id] = true;
                }
            }
        }

        $rows = [];
        foreach ($byCode as $code => $counts) {
            $rows[] = [
                'code' => $code,
                'clients' => $counts['clients'],
                'consultants' => count($counts['consultants']),
            ];
        }

        usort($rows, static fn (array $a, array $b): int => [$b['clients'], $a['code']] <=> [$a['clients'], $b['code']]);

        return $rows;
    }

    /**
     * Recent assignment changes — who moved which client onto or off whose plate.
     *
     * @param  list<string>|null  $tenantIds
     * @return list<array<string, mixed>>
     */
    private static function assignmentFeed(?array $tenantIds): array
    {
        return PlatformAuditLog::query()
            ->with(['platformUser:id,name', 'tenant:id,name,slug'])
            ->whereIn('action', [
                PlatformAuditAction::AssignedConsultant->value,
                PlatformAuditAction::UnassignedConsultant->value,
            ])
            ->when($tenantIds !== null, fn ($q) => $q->whereIn('tenant_id', $tenantIds))
            ->latest('id')
            ->limit(self::ASSIGNMENT_FEED)
            ->get()
            ->map(static fn (PlatformAuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action->value,
                'actor' => $log->platformUser?->name,
                'tenant' => $log->tenant?->name,
                'tenantSlug' => $log->tenant?->slug,
                'consultant' => is_array($log->properties) ? ($log->properties['consultant_name'] ?? null) : null,
                'createdAt' => $log->created_at?->toIso8601String(),
            ])
            ->all();
    }

    // ── Helpers ─────────────────────────────────────────────────────────────────────────────

    /** The pivot timestamp on an eager-loaded consultant, or null if the column was never stamped. */
    private static function pivotDate(PlatformUser $consultant): ?Carbon
    {
        $pivot = $consultant->getRelationValue('pivot');
        $raw = $pivot?->getAttribute('created_at');

        return $raw === null ? null : Carbon::parse($raw);
    }

    private static function latest(?Carbon $a, ?Carbon $b): ?Carbon
    {
        if ($a === null || $b === null) {
            return $a ?? $b;
        }

        return $a->greaterThan($b) ? $a : $b;
    }

    /**
     * Whole calendar days between a moment and today.
     *
     * `startOfDay()` on the left deliberately: the moment is an instant and `today()` is midnight,
     * so subtracting them directly truncates and every count comes out a day short.
     */
    private static function daysSince(?Carbon $moment): ?int
    {
        return $moment === null ? null : (int) $moment->copy()->startOfDay()->diffInDays(Carbon::today());
    }
}
