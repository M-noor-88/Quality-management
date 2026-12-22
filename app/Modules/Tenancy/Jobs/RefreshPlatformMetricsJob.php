<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Jobs;

use App\Modules\Tenancy\Models\PlatformMetric;
use App\Modules\Tenancy\Models\PlatformMetricHistory;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Refreshes per-tenant rollups in central `platform_metrics` (ERD §4.5). Runs hourly.
 *
 * For each tenant it enters the tenant context, reads counts from that schema, then
 * writes the rollup back in the central context. `standards_in_use` is denormalized
 * from each tenant's `management_systems` so the platform dashboard never has to UNION
 * across tenant schemas (Arch §17.3).
 *
 * Sprint 15: also collects findings rollups (open/closed/overdue + closure rate) and writes a
 * **daily history snapshot** into `platform_metrics_history` (idempotent per tenant per day) so the
 * platform dashboard can chart trends.
 *
 * Coverage: also records `last_activity_at` — the newest row in the tenant's own `activity_log`,
 * i.e. when the client last actually used its workspace. That is the client's pulse, and the
 * Coverage page reads it beside the consultant's visit history to separate "nobody is serving
 * them" from "they stopped showing up".
 *
 * System health: fills the last two columns that were declared in the original migration and never
 * written — `active_users_30d` (how many of a client's seats are real) and `storage_bytes` (what
 * the portfolio is costing in disk). Both are deliberately collected **here**, once an hour, rather
 * than by the page that reads them: a page that asked every tenant schema for its own footprint
 * would cost one schema switch per client per request and get slower with every client signed.
 *
 * Defensive by design: a tenant's tables (`users`, `dashboards`, `management_systems`,
 * `settings`, `findings`, `activity_log`) may not exist yet, so every read is guarded by
 * `to_regclass` and falls back to a zero/empty/null default until the table exists.
 */
final class RefreshPlatformMetricsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(): void
    {
        $today = now()->toDateString();

        Tenant::query()->each(function (Tenant $tenant) use ($today): void {
            $stats = $this->collect($tenant);

            PlatformMetric::query()->updateOrCreate(
                ['tenant_id' => $tenant->getKey()],
                [...$stats, 'refreshed_at' => now()],
            );

            PlatformMetricHistory::query()->updateOrCreate(
                ['tenant_id' => $tenant->getKey(), 'captured_on' => $today],
                $this->snapshot($stats),
            );
        });
    }

    /**
     * Gather a tenant's stats from inside its schema. Returns to the central context
     * when done (via $tenant->run), so the caller can write to `platform_metrics`.
     *
     * @return array<string, mixed>
     */
    private function collect(Tenant $tenant): array
    {
        /** @var array<string, mixed> $stats */
        $stats = $tenant->run(fn (): array => [
            'users_count' => $this->countIfExists('users'),
            'active_users_30d' => $this->activeUsers30d(),
            'storage_bytes' => $this->evidenceBytes(),
            'dashboards_count' => $this->countIfExists('dashboards'),
            'standards_in_use' => $this->standardsInUse(),
            'setup_completed' => $this->setupCompleted(),
            'last_activity_at' => $this->lastActivityAt(),
            ...$this->findingsStats(),
        ]);

        return $stats;
    }

    /**
     * The history snapshot columns (a subset of the current rollup). Every column written here is
     * one the System health / dashboard trends read back as a time series, so a column added to
     * `collect()` only becomes trendable once it is also added here.
     *
     * @param  array<string, mixed>  $stats
     * @return array<string, mixed>
     */
    private function snapshot(array $stats): array
    {
        return [
            'users_count' => $stats['users_count'],
            'active_users_30d' => $stats['active_users_30d'],
            'storage_bytes' => $stats['storage_bytes'],
            'dashboards_count' => $stats['dashboards_count'],
            'findings_open' => $stats['findings_open'],
            'findings_closed' => $stats['findings_closed'],
            'findings_overdue' => $stats['findings_overdue'],
            'setup_completed' => $stats['setup_completed'],
        ];
    }

    private function countIfExists(string $table): int
    {
        if (! $this->tableExists($table)) {
            return 0;
        }

        return (int) DB::scalar("SELECT count(*) FROM {$table}");
    }

    /**
     * Findings rollups for a tenant: open (not closed), closed, overdue (past due + not closed),
     * and the closure rate (closed ÷ total). Zeroed until the `findings` table exists.
     *
     * @return array{findings_open: int, findings_closed: int, findings_overdue: int, closure_rate: float}
     */
    private function findingsStats(): array
    {
        if (! $this->tableExists('findings')) {
            return ['findings_open' => 0, 'findings_closed' => 0, 'findings_overdue' => 0, 'closure_rate' => 0.0];
        }

        $total = (int) DB::scalar('SELECT count(*) FROM findings');
        $closed = (int) DB::scalar("SELECT count(*) FROM findings WHERE status = 'closed'");
        $overdue = (int) DB::scalar("SELECT count(*) FROM findings WHERE status <> 'closed' AND due_date < CURRENT_DATE");

        return [
            'findings_open' => $total - $closed,
            'findings_closed' => $closed,
            'findings_overdue' => $overdue,
            'closure_rate' => $total > 0 ? round($closed / $total * 100, 2) : 0.0,
        ];
    }

    /**
     * @return list<string>
     */
    private function standardsInUse(): array
    {
        if (! $this->tableExists('management_systems')) {
            return [];
        }

        return DB::table('management_systems')
            ->where('status', 'active')
            ->orderBy('standard_code')
            ->pluck('standard_code')
            ->all();
    }

    /**
     * When anyone in this workspace last did something the audit trail recorded — the client's own
     * pulse, as opposed to the consultant's. `activity_log` is the tenant's append-only trail
     * (R14), so its newest row is the last real use of the system.
     *
     * Returned as a string rather than a Carbon so it crosses back out of `$tenant->run()` without
     * carrying a tenant-bound connection with it.
     */
    private function lastActivityAt(): ?string
    {
        if (! $this->tableExists('activity_log')) {
            return null;
        }

        $latest = DB::scalar('SELECT max(created_at) FROM activity_log');

        return $latest === null ? null : (string) $latest;
    }

    /**
     * How many of this client's seats are **real** — distinct people who did something the audit
     * trail recorded in the last 30 days.
     *
     * Joined against `users` rather than counting `activity_log.causer_id` directly, for two
     * reasons. It discards system-generated rows (`causer_id` is nullable) and rows left behind by
     * a since-deleted user, so the result can never exceed `users_count` — "3 of 40 seats active"
     * is only readable if the numerator genuinely fits inside the denominator. `causer_type` is the
     * tenant `User` model for every row a person caused, so joining on id is exact.
     *
     * Needs both tables; a workspace mid-provision has neither.
     */
    private function activeUsers30d(): int
    {
        if (! $this->tableExists('activity_log') || ! $this->tableExists('users')) {
            return 0;
        }

        return (int) DB::scalar(<<<'SQL'
            SELECT count(DISTINCT a.causer_id)
            FROM activity_log a
            JOIN users u ON u.id = a.causer_id
            WHERE a.created_at >= now() - interval '30 days'
        SQL);
    }

    /**
     * What this client's evidence occupies on disk.
     *
     * Deliberately **not** filtered by `archived_at`. R13 is archive-not-delete: unlinking an
     * evidence file stamps `archived_at` and leaves both the row and the file on disk, so an
     * archived file still costs exactly as much quota as a live one. Filtering it out — the natural
     * instinct, and what every other read of this table does — would under-report the footprint by
     * a margin that grows for as long as the platform runs.
     *
     * This is evidence-file bytes only, not the size of the database. The page that reads it says
     * so; the column keeps its original name.
     */
    private function evidenceBytes(): int
    {
        if (! $this->tableExists('evidence_files')) {
            return 0;
        }

        return (int) DB::scalar('SELECT coalesce(sum(size_bytes), 0) FROM evidence_files');
    }

    private function setupCompleted(): bool
    {
        if (! $this->tableExists('settings')) {
            return false;
        }

        return (bool) DB::scalar('SELECT setup_completed FROM settings WHERE id = 1');
    }

    private function tableExists(string $table): bool
    {
        // Resolves within the current (tenant) search_path.
        return DB::selectOne('SELECT to_regclass(?) AS reg', [$table])->reg !== null;
    }
}
