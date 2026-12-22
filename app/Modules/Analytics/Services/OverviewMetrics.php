<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use App\Modules\Access\Models\Department;
use App\Modules\Access\Models\User;
use App\Modules\Findings\Enums\FindingSeverity;
use App\Modules\Findings\Models\Finding;
use App\Modules\Forms\Models\Field;
use App\Modules\Notifications\Models\Task;
use App\Modules\Structure\Enums\ScheduleState;
use App\Modules\Structure\Models\Activity;
use App\Modules\Structure\Models\ActivitySchedule;
use App\Modules\Structure\Models\ManagementSystem;
use App\Modules\Structure\Models\Process;
use App\Modules\Structure\Services\ActivityScheduleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity as AuditActivity;

/**
 * The curated executive overview for the org home (Sprint 14, Anchor §14 Scenario 6). Computes the
 * operational KPIs the widget engine can't express — findings/tasks/compliance — **scoped to the
 * viewing user's departments** (admin = all; others = their `user_departments`, so a Production
 * manager's home reflects Production only — R3/R6/R7, AC-6). Overdue is derived from `due_date`,
 * never stored (mirrors Finding::isOverdue / Sprint 11).
 *
 * The home is deliberately narrow: KPIs, the personal focus band, the compliance schedule and the
 * open-by-severity breakdown — the questions a landing page has to answer. The findings trend, the
 * per-standard split and the audit feed are *not* computed here; they belong to Analytics, the boards
 * a user builds, and the Audit Log, and computing them for a page that no longer renders them cost
 * three queries on every dashboard load. `forOrganization()` still returns them: the consultant's
 * read-only client view is one screen with no navigation behind it, so it does need the whole picture.
 *
 * `severity` is gated by `view_dashboard`, so the payload never carries data the user may not see
 * (defense in depth, not just hidden UI). KPIs + "your focus" are available to everyone.
 */
final class OverviewMetrics
{
    private const TREND_MONTHS = 6;

    public function __construct(private readonly ActivityScheduleService $schedules) {}

    /**
     * @return array<string, mixed>
     */
    public function forUser(User $user): array
    {
        $deptIds = $user->isAdmin() ? null : ($user->departmentIds() ?: [0]);
        $canViewAnalytics = $user->isAdmin() || $user->hasPermission('view_dashboard');

        return [
            'kpis' => $this->kpis($deptIds),
            'focus' => $this->focus($user),
            'schedule' => $this->schedule($deptIds),
            'severity' => $canViewAnalytics ? $this->bySeverity($deptIds) : null,
            'structure' => $this->structure($deptIds),
            'canViewAnalytics' => $canViewAnalytics,
        ];
    }

    /**
     * The whole-org executive overview for a read-only consultant view. Same blocks as the org home,
     * but unscoped (every department — a consultant consults on the entire organization, like an
     * admin) and without the personal "focus" band or view-gating. Runs inside the tenant schema
     * (called from the central ConsultationController via `$tenant->run()`), so the models resolve to
     * the client's data — never another tenant's (AC-5).
     *
     * @return array<string, mixed>
     */
    public function forOrganization(): array
    {
        return [
            'kpis' => $this->kpis(null),
            'schedule' => $this->schedule(null),
            'trend' => $this->findingsTrend(null),
            'severity' => $this->bySeverity(null),
            'byStandard' => $this->byStandard(null),
            'feed' => $this->feed(),
        ];
    }

    /**
     * The compliance-schedule posture (Activity Scheduling): how many scheduled activities are
     * overdue / due soon / on track, plus the specific overdue + upcoming ones to list — all
     * **department-scoped** (null = all, admin). Overdue/due-soon are derived live per the same rule
     * the reminder job uses (read-only here: the dashboard never advances a schedule or sends).
     *
     * @param  list<int>|null  $deptIds
     * @return array<string, mixed>
     */
    private function schedule(?array $deptIds): array
    {
        $schedules = ActivitySchedule::query()
            ->where('is_active', true)
            ->whereHas('activity', function (Builder $q) use ($deptIds): void {
                $q->where('status', 'open');
                if ($deptIds !== null) {
                    $q->whereHas('process', fn (Builder $p) => $p->whereIn('department_id', $deptIds));
                }
            })
            ->with('activity.process.department')
            ->get();

        $counts = ['overdue' => 0, 'dueSoon' => 0, 'onTrack' => 0];
        $items = [];

        foreach ($schedules as $schedule) {
            $state = $this->schedules->evaluate($schedule);

            $counts[match ($state) {
                ScheduleState::Overdue => 'overdue',
                ScheduleState::DueSoon => 'dueSoon',
                ScheduleState::OnTrack => 'onTrack',
            }]++;

            if ($state !== ScheduleState::OnTrack) {
                $items[] = [
                    'activityId' => $schedule->activity_id,
                    'name' => (string) $schedule->activity?->name,
                    'department' => $schedule->activity?->process?->department?->name,
                    'dueOn' => $schedule->next_due_on->toDateString(),
                    'state' => $state->value,
                ];
            }
        }

        // Overdue first, then earliest due date — the order the card lists them.
        usort($items, static fn (array $a, array $b): int => [$a['state'] === 'overdue' ? 0 : 1, $a['dueOn']]
            <=> [$b['state'] === 'overdue' ? 0 : 1, $b['dueOn']]);

        return [...$counts, 'items' => array_slice($items, 0, 8)];
    }

    /**
     * How much quality system actually exists — the activated standards and the size of each level
     * beneath them. Department-scoped like everything else on the home, so a manager reads *their*
     * structure, not the organization's: their departments, the processes inside them, the
     * activities under those, the fields on those activities, and the people assigned to them.
     *
     * Six index-backed COUNTs on small tables. They replace no chart — this block answers "is my
     * system built, and how big is it", which nothing else on the home says.
     *
     * @param  list<int>|null  $deptIds  null = all departments (admin)
     * @return array<string, mixed>
     */
    private function structure(?array $deptIds): array
    {
        // Narrows any query that reaches a `processes.department_id`; a no-op for an admin.
        $inScope = fn (Builder $q): Builder => $deptIds === null
            ? $q
            : $q->whereIn('department_id', $deptIds);

        return [
            // The standard codes the org has switched on ("ISO 9001:2015"), in display order.
            'standards' => ManagementSystem::query()
                ->where('status', 'active')
                ->when($deptIds !== null, fn (Builder $q) => $q->whereHas(
                    'processes',
                    fn (Builder $p) => $p->whereIn('department_id', $deptIds),
                ))
                ->orderBy('sort_order')->orderBy('id')
                ->pluck('standard_code')
                ->all(),
            'departments' => $deptIds === null ? Department::query()->count() : count($deptIds),
            'processes' => Process::query()->tap($inScope)->count(),
            'activities' => Activity::query()
                ->whereHas('process', fn (Builder $q) => $inScope($q))
                ->count(),
            'fields' => Field::query()
                ->whereHas('activity.process', fn (Builder $q) => $inScope($q))
                ->count(),
            'users' => User::query()
                ->where('status', 'active')
                ->when($deptIds !== null, fn (Builder $q) => $q->whereHas(
                    'departments',
                    fn (Builder $d) => $d->whereIn('departments.id', $deptIds),
                ))
                ->count(),
        ];
    }

    /**
     * Department-scoped operational KPIs. Overdue is computed (`due_date < today` and not closed),
     * matching Finding::isOverdue; the partial indexes on open/overdue findings back these counts.
     *
     * @param  list<int>|null  $deptIds  null = all departments (admin)
     * @return array<string, int|float|null>
     */
    private function kpis(?array $deptIds): array
    {
        $total = $this->findings($deptIds)->count();
        $closed = $this->findings($deptIds)->where('status', 'closed')->count();
        $overdue = $this->findings($deptIds)
            ->where('status', '<>', 'closed')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', Carbon::today())
            ->count();

        $activeActivities = Activity::query()
            ->where('status', 'open')
            ->when($deptIds !== null, fn (Builder $q) => $q->whereHas(
                'process',
                fn (Builder $p) => $p->whereIn('department_id', $deptIds),
            ))
            ->count();

        return [
            'openFindings' => $total - $closed,
            'overdueFindings' => $overdue,
            'closedFindings' => $closed,
            'closureRate' => $total > 0 ? round($closed / $total * 100, 1) : null,
            'activeActivities' => $activeActivities,
        ];
    }

    /**
     * The viewing user's personal queue (not department-scoped — these are their own).
     *
     * @return array<string, int>
     */
    private function focus(User $user): array
    {
        $myTasks = fn (): Builder => Task::query()
            ->where('assignee_id', $user->id)
            ->where('status', '<>', 'done');

        return [
            'myOpenFindings' => Finding::query()
                ->where('owner_id', $user->id)
                ->where('status', '<>', 'closed')
                ->count(),
            'myPendingTasks' => $myTasks()->count(),
            'myOverdueTasks' => $myTasks()
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', Carbon::today())
                ->count(),
        ];
    }

    /**
     * Findings opened vs. closed per month (last 6 months) as a line ChartData payload — the exact
     * shape the ChartRenderer consumes, so the home reuses the chart components with no new code.
     *
     * @param  list<int>|null  $deptIds
     * @return array<string, mixed>
     */
    private function findingsTrend(?array $deptIds): array
    {
        $start = Carbon::today()->startOfMonth()->subMonths(self::TREND_MONTHS - 1);

        /** @var Collection<int, string> $keys */
        $keys = Collection::make(range(self::TREND_MONTHS - 1, 0))
            ->map(fn (int $i): string => Carbon::today()->startOfMonth()->subMonths($i)->format('Y-m'));

        $opened = $this->monthlyCounts($this->findings($deptIds)->where('created_at', '>=', $start), 'created_at');
        $closed = $this->monthlyCounts(
            $this->findings($deptIds)->whereNotNull('closed_at')->where('closed_at', '>=', $start),
            'closed_at',
        );

        return [
            'type' => 'line',
            'format' => 'number',
            'categories' => $keys->all(),
            'series' => [
                ['name' => 'Opened', 'data' => $keys->map(fn (string $k): int => $opened[$k] ?? 0)->all()],
                ['name' => 'Closed', 'data' => $keys->map(fn (string $k): int => $closed[$k] ?? 0)->all()],
            ],
        ];
    }

    /**
     * Open findings by severity, as a pie ChartData payload (empty values → the page shows a
     * no-data state). Only severities with a count appear.
     *
     * @param  list<int>|null  $deptIds
     * @return array<string, mixed>
     */
    private function bySeverity(?array $deptIds): array
    {
        $rows = $this->findings($deptIds)
            ->where('status', '<>', 'closed')
            ->selectRaw('severity, count(*) as c')
            ->groupBy('severity')
            ->pluck('c', 'severity');

        $labels = [];
        $values = [];
        foreach ($rows as $severity => $count) {
            $labels[] = FindingSeverity::from((string) $severity)->label();
            $values[] = (int) $count;
        }

        return ['type' => 'pie', 'format' => 'number', 'labels' => $labels, 'values' => $values];
    }

    /**
     * Open findings per management system (compliance posture), as a bar ChartData payload. Only
     * standards with open findings in scope appear.
     *
     * @param  list<int>|null  $deptIds
     * @return array<string, mixed>
     */
    private function byStandard(?array $deptIds): array
    {
        $counts = $this->findings($deptIds)
            ->where('status', '<>', 'closed')
            ->selectRaw('management_system_id, count(*) as c')
            ->groupBy('management_system_id')
            ->pluck('c', 'management_system_id');

        $names = ManagementSystem::query()
            ->whereIn('id', $counts->keys()->all() ?: [0])
            ->orderBy('name')
            ->pluck('name', 'id');

        $categories = [];
        $data = [];
        foreach ($names as $id => $name) {
            $categories[] = (string) $name;
            $data[] = (int) $counts[$id];
        }

        return [
            'type' => 'bar',
            'format' => 'number',
            'categories' => $categories,
            'series' => [['name' => 'Open findings', 'data' => $data]],
        ];
    }

    /**
     * The latest audit events (admin-only — the full viewer is admin-only, and `activity_log` has no
     * department dimension to scope by safely).
     *
     * @return list<array<string, mixed>>
     */
    private function feed(): array
    {
        return AuditActivity::query()
            ->with('causer')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(static fn (AuditActivity $a): array => [
                'id' => (int) $a->id,
                'description' => (string) $a->description,
                'subject' => $a->subject_type !== null ? class_basename((string) $a->subject_type) : null,
                'causer' => $a->causer?->getAttribute('name'),
                'at' => $a->created_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * A fresh, department-scoped findings query (null = all departments).
     *
     * @param  list<int>|null  $deptIds
     * @return Builder<Finding>
     */
    private function findings(?array $deptIds): Builder
    {
        return Finding::query()
            ->when($deptIds !== null, fn (Builder $q) => $q->whereIn('department_id', $deptIds));
    }

    /**
     * Count rows per `YYYY-MM` bucket of a timestamp column (UTC session timezone, ERD §0).
     *
     * @param  Builder<Finding>  $query
     * @return Collection<string, int>
     */
    private function monthlyCounts(Builder $query, string $column): Collection
    {
        return $query
            ->selectRaw("to_char({$column}, 'YYYY-MM') as ym, count(*) as c")
            ->groupBy('ym')
            ->pluck('c', 'ym')
            ->map(static fn ($c): int => (int) $c);
    }
}
