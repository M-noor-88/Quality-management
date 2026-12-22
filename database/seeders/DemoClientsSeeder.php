<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Tenancy\Actions\AssignConsultantAction;
use App\Modules\Tenancy\Actions\CreateOrganizationAction;
use App\Modules\Tenancy\Actions\UnassignConsultantAction;
use App\Modules\Tenancy\Enums\PlatformRole;
use App\Modules\Tenancy\Jobs\ProvisionTenantJob;
use App\Modules\Tenancy\Jobs\RefreshPlatformMetricsJob;
use App\Modules\Tenancy\Models\Lead;
use App\Modules\Tenancy\Models\PlatformMetric;
use App\Modules\Tenancy\Models\PlatformMetricHistory;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Models\Standard;
use App\Modules\Tenancy\Models\Tenant;
use Database\Seeders\Demo\Blueprints\AmalHospitalBlueprint;
use Database\Seeders\Demo\Blueprints\KhaleejLogisticsBlueprint;
use Database\Seeders\Demo\Blueprints\NukhbaFoodsBlueprint;
use Database\Seeders\Demo\Blueprints\OfoqTechBlueprint;
use Database\Seeders\Demo\Blueprints\RawafidPlasticsBlueprint;
use Database\Seeders\Demo\ClientBlueprint;
use Database\Seeders\Demo\TenantScenarioBuilder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Seeds five complete demo client organizations — the ones shown to a prospect.
 *
 *     php artisan db:seed --class=Database\\Seeders\\DemoClientsSeeder
 *
 * Each client is a different sector against a different pair of standards, so the Platform Console
 * portfolio reads as a real book of business rather than five copies of one company:
 *
 *   | slug     | organization                          | standards                     |
 *   |----------|---------------------------------------|-------------------------------|
 *   | rawafid  | شركة روافد للصناعات البلاستيكية        | ISO 9001 + ISO 14001          |
 *   | nukhba   | شركة نخبة الغذاء للصناعات الغذائيّة     | ISO 22000 + ISO 9001          |
 *   | amal     | مستشفى الأمل التخصّصيّ                  | ISO 9001 + ISO 45001          |
 *   | ofoq     | شركة أفق للحلول التقنيّة                | ISO 27001 + ISO 9001          |
 *   | khaleej  | شركة الخليج للخدمات اللوجستيّة           | ISO 9001 + ISO 45001          |
 *
 * ## What this writes to the CENTRAL (public) schema
 *
 *  - `standards`      — the catalog rows the five scenarios reference, created if a fresh install
 *                       has not seeded them (`Standard::DEFAULTS`).
 *  - `platform_users` — five consultants (`consultant` role) beside the existing super admin, each
 *                       with the same demo password so the Console can be shown from their seat.
 *  - `tenants` + `domains`      — via CreateOrganizationAction, which also provisions the schema.
 *  - `consultant_assignments`   — one consultant per client (R2 scoping is what makes the
 *                                 consultant's Console view interesting to demo).
 *  - `platform_audit_logs`      — written by the Actions above; nothing is inserted by hand.
 *  - `platform_metrics`         — refreshed from the real tenant data once seeding completes.
 *  - `platform_metrics_history` — 45 days of daily snapshots, so the Console's trend cards have
 *                                 something to measure. See {@see backfillHistory()} — this is the
 *                                 one place the seeder synthesizes rather than derives, and it is
 *                                 anchored on today's real numbers.
 *  - `leads`                    — five "Contact us" enquiries so the Console inbox is not empty.
 *
 * Idempotent: re-running skips any tenant whose schema already carries a scenario, and every
 * central write is a firstOrCreate / assignment that is a no-op the second time.
 */
class DemoClientsSeeder extends Seeder
{
    /** Local-demo password for every seeded account — org users and consultants alike. */
    private const PASSWORD = 'password';

    /** @return list<class-string<ClientBlueprint>> */
    private function blueprints(): array
    {
        return [
            RawafidPlasticsBlueprint::class,
            NukhbaFoodsBlueprint::class,
            AmalHospitalBlueprint::class,
            OfoqTechBlueprint::class,
            KhaleejLogisticsBlueprint::class,
        ];
    }

    public function run(CreateOrganizationAction $onboard, AssignConsultantAction $assign): void
    {
        // Onboarding queues ProvisionTenantJob (schema + migrations) onto the real queue, which is
        // right in production and useless in a seeder — the next line would enter a schema that does
        // not exist yet. Forcing the sync driver for this run keeps the production code path intact
        // while making it complete before we continue.
        config(['queue.default' => 'sync']);

        $superAdmin = $this->superAdmin();
        $this->seedStandards();

        $summary = [];

        foreach ($this->blueprints() as $blueprintClass) {
            /** @var ClientBlueprint $blueprint */
            $blueprint = new $blueprintClass;
            $definition = $blueprint->definition();

            $this->command->newLine();
            $this->command->info("→ {$definition['name']}  ({$definition['slug']})");

            // Central: tenant row + subdomain + schema + migrations + empty metrics row + audit entry.
            $tenant = $onboard->execute(
                $definition['name'],
                $definition['slug'],
                $definition['primary_standard'],
                $superAdmin,
            );

            // Onboarding stamps `created_at` at the moment the seeder runs, which would put every
            // client's whole history on one day: no org-growth curve, and "with QMS 0 days" on a
            // client whose records go back to January. Anchored to the blueprint's activation
            // instead, a week or so before the org finished its Setup Wizard.
            DB::table('tenants')->where('id', $tenant->id)->update([
                'created_at' => Carbon::parse((string) $definition['activated_at'])->subDays(9)->setTime(11, 0),
            ]);

            // ProvisionTenantJob is ShouldBeUnique, so the dispatch above can be swallowed by a lock
            // left behind by an earlier (unprocessed) queued dispatch. Running it directly bypasses
            // the queue entirely and is idempotent by design — the schema is guaranteed to exist
            // before we enter it.
            dispatch_sync(new ProvisionTenantJob($tenant));

            [$consultantName, $consultantEmail] = $definition['consultant'];
            $consultant = $this->consultant($consultantName, $consultantEmail);
            $assign->execute($consultant, $tenant, $superAdmin);

            $counts = $this->seedTenant($tenant, $definition);
            $summary[] = [$definition['slug'], $definition['name'], $counts];
        }

        $this->seedLeads();
        $this->seedCoverageHistory($superAdmin);
        $this->refreshPortfolioMetrics();
        $this->report($summary);
    }

    // -------------------------------------------------------------------------------------------
    // Central schema
    // -------------------------------------------------------------------------------------------

    private function superAdmin(): PlatformUser
    {
        /** @var PlatformUser $admin */
        $admin = PlatformUser::query()->firstOrCreate(
            ['email' => 'admin@qms.test'],
            [
                'name' => 'QMS Super Admin',
                'password' => self::PASSWORD,
                'role' => PlatformRole::SuperAdmin,
                'is_active' => true,
            ],
        );

        return $admin;
    }

    /**
     * The catalog the tenant Setup Wizard and the onboarding form both read from. Created here
     * rather than assumed, so the seeder works on a database that has never run the console's
     * standards seed.
     */
    private function seedStandards(): void
    {
        foreach (Standard::DEFAULTS as $order => $name) {
            Standard::query()->firstOrCreate(
                ['name' => $name],
                ['is_active' => true, 'sort_order' => $order],
            );
        }
    }

    /**
     * A consultant on the QMS roster. CreateConsultantAction mints a random one-time password,
     * which is right in production and wrong for a demo you have to sign into — so the row is
     * created directly with the shared demo password.
     */
    private function consultant(string $name, string $email): PlatformUser
    {
        /** @var PlatformUser $consultant */
        $consultant = PlatformUser::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => self::PASSWORD,
                'role' => PlatformRole::Consultant,
                'is_active' => true,
            ],
        );

        return $consultant;
    }

    /** Prospects in the Console's contact-us inbox — three still open, two already followed up. */
    private function seedLeads(): void
    {
        $rows = [
            ['ماجد العنقري', 'majed@alrabie-ind.com', 'مصانع الربيع للصناعات المعدنيّة', 'نستعد لتجديد شهادة ISO 9001 في الربع الأوّل ونبحث عن منصّة تدير المخالفات والإجراءات التصحيحيّة بدل ملفّات الإكسل. كم يستغرق التهيئة لمصنع بأربعة أقسام؟', 2, false],
            ['نورة الفيفي', 'n.alfaifi@dar-almanal.sa', 'شركة دار المنال للمقاولات', 'لدينا ثلاثة مشاريع قائمة ونحتاج لوحة واحدة تجمع مؤشّرات السلامة لكلّ مشروع. هل يمكن فصل الصلاحيّات حسب المشروع؟', 5, false],
            ['عبدالعزيز الحمود', 'aziz@saqr-logistics.com', 'صقر للخدمات اللوجستيّة', 'اطّلعنا على العرض ونودّ جلسة تعريفيّة للفريق التنفيذيّ الأسبوع القادم إن أمكن.', 9, false],
            ['هند المزروع', 'hind@waadclinics.sa', 'مجمّع وعد الطبّيّ', 'نبحث عن نظام يربط حوادث سلامة المرضى بالإجراءات التصحيحيّة. هل لديكم تجربة في القطاع الصحّيّ؟', 17, true],
            ['فيصل بن دخيل', 'faisal@tamayuz-food.com', 'تمايز للصناعات الغذائيّة', 'نطبّق ISO 22000 حاليًّا ورقيًّا ونريد الانتقال إلى نظام رقميّ قبل مراجعة الجهة المانحة.', 24, true],
        ];

        foreach ($rows as [$name, $email, $company, $message, $daysAgo, $handled]) {
            $createdAt = Carbon::today()->subDays($daysAgo)->setTime(10, 40);

            Lead::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'company' => $company,
                    'message' => $message,
                    'handled_at' => $handled ? $createdAt->copy()->addDays(2) : null,
                    'handled_by' => $handled ? $this->superAdmin()->id : null,
                    'created_at' => $createdAt,
                    'updated_at' => $handled ? $createdAt->copy()->addDays(2) : $createdAt,
                ],
            );
        }
    }

    /**
     * Consultant contact history — what the Coverage page measures.
     *
     * The visit trail (`visited_dashboard` / `opened_consultation`) is written when staff actually
     * open a client, so a freshly seeded database has none and Coverage would correctly report
     * "never opened" for every client. True, and a useless demo: the page would show one flat
     * danger state instead of the three it exists to tell apart.
     *
     * This lays down a portfolio that shows all three at once — two clients served recently, one
     * whose consultant has drifted past the 30-day window, one never opened at all, and one left
     * with no consultant after a roll-off. That last one also gives the roster an idle seat, so
     * "spare capacity" is visible rather than theoretical.
     *
     * `platform_audit_logs` is append-only (R-3), so history is INSERTed with its real timestamp —
     * nothing here updates an audit row. The assignment pivot carries no such trigger, so the
     * assignment dates are back-dated normally; they are what starts the silence clock.
     *
     * @var array<string, array{0: int, 1: int|null, 2: bool}> slug => [assigned N days ago, last opened N days ago (null = never), roll off?]
     */
    private const COVERAGE = [
        'rawafid' => [210, 2, false],
        'nukhba' => [180, 9, false],
        'amal' => [150, 41, false],
        'ofoq' => [90, null, false],
        'khaleej' => [120, 6, true],
    ];

    private function seedCoverageHistory(PlatformUser $superAdmin): void
    {
        // Audit rows can only ever be appended, so a second run would stack a duplicate history
        // rather than replace it. One check keeps the seeder re-runnable.
        $alreadySeeded = DB::table('platform_audit_logs')
            ->whereIn('action', ['visited_dashboard', 'opened_consultation'])
            ->exists();

        if ($alreadySeeded) {
            $this->command->warn('   contact history already recorded — skipping.');

            return;
        }

        $unassign = app(UnassignConsultantAction::class);

        foreach (self::COVERAGE as $slug => [$assignedDaysAgo, $lastSeenDaysAgo, $rollOff]) {
            $tenant = Tenant::query()->where('slug', $slug)->first();
            if ($tenant === null) {
                continue;
            }

            /** @var PlatformUser|null $consultant */
            $consultant = $tenant->consultants()->first();
            if ($consultant === null) {
                continue;
            }

            $assignedAt = Carbon::today()->subDays($assignedDaysAgo)->setTime(9, 0);

            DB::table('consultant_assignments')
                ->where('tenant_id', $tenant->id)
                ->where('platform_user_id', $consultant->id)
                ->update(['created_at' => $assignedAt]);

            if ($lastSeenDaysAgo !== null) {
                // A short run of visits ending at the stated recency — one visit reads as a
                // one-off, and the page is about whether someone is showing up regularly.
                foreach ([$lastSeenDaysAgo, $lastSeenDaysAgo + 18, $lastSeenDaysAgo + 47] as $index => $daysAgo) {
                    if ($daysAgo >= $assignedDaysAgo) {
                        continue;
                    }

                    $this->recordVisit(
                        $consultant->id,
                        $tenant->id,
                        Carbon::today()->subDays($daysAgo)->setTime(10, 20),
                        $index === 0 ? 'opened_consultation' : 'visited_dashboard',
                    );
                }
            }

            // A super admin looking in is not service delivery — seeded so the demo can show that
            // a recent spot-check does not clear a client whose consultant has gone quiet.
            $this->recordVisit($superAdmin->id, $tenant->id, Carbon::today()->subDays(3)->setTime(16, 5));

            if ($rollOff) {
                $unassign->execute($consultant, $tenant, $superAdmin);
            }
        }
    }

    /** Append one "someone opened this client" entry at a historical moment. */
    private function recordVisit(int $platformUserId, string $tenantId, Carbon $at, string $action = 'visited_dashboard'): void
    {
        DB::table('platform_audit_logs')->insert([
            'platform_user_id' => $platformUserId,
            'tenant_id' => $tenantId,
            'action' => $action,
            'properties' => null,
            'created_at' => $at,
        ]);
    }

    // -------------------------------------------------------------------------------------------
    // Tenant schema
    // -------------------------------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $definition
     * @return array<string, int>
     */
    private function seedTenant(Tenant $tenant, array $definition): array
    {
        $consultantId = (int) PlatformUser::query()
            ->where('email', $definition['consultant'][1])
            ->value('id');

        /** @var array<string, int> $counts */
        $counts = $tenant->run(function () use ($definition, $consultantId): array {
            if (TenantScenarioBuilder::alreadySeeded()) {
                $this->command->warn("   already populated — skipping content for '{$definition['slug']}'.");

                return [];
            }

            return (new TenantScenarioBuilder($this->command))
                ->forConsultant($consultantId)
                ->build($definition);
        });

        if ($counts !== []) {
            $this->command->line(sprintf(
                '   %d departments · %d users · %d activities · %d fields · %d formulas · %d records · %d widgets · %d findings',
                $counts['departments'], $counts['users'], $counts['activities'], $counts['fields'],
                $counts['formulas'], $counts['records'], $counts['widgets'], $counts['findings'],
            ));
        }

        return $counts;
    }

    // -------------------------------------------------------------------------------------------
    // Portfolio rollups
    // -------------------------------------------------------------------------------------------

    /**
     * Run the real rollup job so `platform_metrics` reflects what was actually seeded, then give
     * the Console's trend cards a past to compare against.
     */
    private function refreshPortfolioMetrics(): void
    {
        $this->command->newLine();
        $this->command->info('Refreshing platform rollups…');

        dispatch_sync(new RefreshPlatformMetricsJob);
        $this->backfillHistory();
    }

    /**
     * Synthesize 45 days of daily snapshots per tenant, walking **backwards** from the row the
     * rollup job just wrote — so today's snapshot is the true one and each earlier day is a
     * plausible step toward it: fewer users, fewer dashboards, more open findings, fewer closed.
     *
     * This is the only fabricated data in the seeder, and it is deliberate: `platform_metrics_history`
     * is written one row per tenant per day by a scheduled job, so a database seeded today would
     * otherwise show a single point — and the Console correctly refuses to draw a trend through one
     * point ("No trend yet"). A demo needs the curve. Existing snapshots are never overwritten.
     */
    private function backfillHistory(): void
    {
        $days = 45;

        PlatformMetric::query()->get()->each(function (PlatformMetric $metric) use ($days): void {
            $open = (int) $metric->findings_open;
            $closed = (int) $metric->findings_closed;
            $overdue = (int) $metric->findings_overdue;
            $users = (int) $metric->users_count;
            $dashboards = (int) $metric->dashboards_count;

            for ($ago = 1; $ago <= $days; $ago++) {
                // Older days: the closed pile shrinks, the open pile grows, the team is smaller.
                $progress = $ago / $days;

                PlatformMetricHistory::query()->firstOrCreate(
                    [
                        'tenant_id' => $metric->tenant_id,
                        'captured_on' => Carbon::today()->subDays($ago)->toDateString(),
                    ],
                    [
                        'users_count' => max(1, $users - (int) round($progress * 2)),
                        'dashboards_count' => $ago > 30 ? max(0, $dashboards - 1) : $dashboards,
                        'findings_open' => $open + (int) round($progress * $closed),
                        'findings_closed' => max(0, $closed - (int) round($progress * $closed)),
                        'findings_overdue' => max(0, $overdue - (int) round($progress * $overdue)),
                        'setup_completed' => true,
                    ],
                );
            }
        });
    }

    /**
     * @param  list<array{0:string, 1:string, 2:array<string, int>}>  $summary
     */
    private function report(array $summary): void
    {
        $this->command->newLine();
        $this->command->table(
            ['Subdomain', 'Organization', 'Users', 'Activities', 'Records', 'Findings'],
            array_map(static fn (array $row): array => [
                $row[0].'.localhost',
                $row[1],
                $row[2]['users'] ?? '—',
                $row[2]['activities'] ?? '—',
                $row[2]['records'] ?? '—',
                $row[2]['findings'] ?? '—',
            ], $summary),
        );

        $this->command->newLine();
        $this->command->info('Every account uses the password: '.self::PASSWORD);
        $this->command->line('  Platform Console  → http://localhost:8000/login  ·  admin@qms.test');
        $this->command->line('  Consultant seats  → tariq@qms.test · salma@qms.test · hisham@qms.test · abdullah@qms.test · nouf@qms.test');
        $this->command->line('  Org admins        → fahad@rawafid.test · yasser@nukhba.test · mona@amal.test · anas@ofoq.test · saleh@khaleej.test');
        $this->command->newLine();
        $this->command->comment('Tenant subdomains need a wildcard host entry (e.g. rawafid.localhost) — see CENTRAL_DOMAIN in .env.');
    }
}
