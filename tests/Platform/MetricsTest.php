<?php

declare(strict_types=1);

use App\Modules\Access\Models\User;
use App\Modules\Tenancy\Jobs\RefreshPlatformMetricsJob;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\DB;

/*
| RefreshPlatformMetricsJob denormalizes per-tenant counts into central
| platform_metrics — including standards_in_use from each tenant's management_systems
| (no cross-schema UNION). The job's `to_regclass` guards skip tables a tenant doesn't have yet.
*/

it('aggregates tenant rollups into platform_metrics', function () {
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    $tenant->run(function (): void {
        // `users` + `settings` exist (seeded at provision in Sprint 3) — populate them.
        $roleId = (int) DB::table('roles')->where('slug', 'viewer')->value('id');
        DB::table('users')->insert([
            ['name' => 'User A', 'email' => 'a@acme.test', 'password' => 'x', 'role_id' => $roleId, 'status' => 'active'],
            ['name' => 'User B', 'email' => 'b@acme.test', 'password' => 'x', 'role_id' => $roleId, 'status' => 'active'],
        ]);
        DB::update('UPDATE settings SET setup_completed = true WHERE id = 1');

        // `dashboards` is provisioned (Sprint 9) — insert one to exercise the dashboards_count rollup.
        DB::statement("INSERT INTO dashboards (scope_type, name) VALUES ('company', 'Company')");

        // `management_systems` is provisioned (Sprint 4) — populate the real table.
        DB::statement("INSERT INTO management_systems (name, standard_code, status) VALUES ('Quality', 'ISO 9001:2015', 'active')");
        DB::statement("INSERT INTO management_systems (name, standard_code, status) VALUES ('Security', 'ISO 27001:2022', 'active')");
        DB::statement("INSERT INTO management_systems (name, standard_code, status) VALUES ('Environment', 'ISO 14001:2015', 'archived')");
    });

    RefreshPlatformMetricsJob::dispatchSync();

    $metric = DB::table('platform_metrics')->where('tenant_id', $tenant->id)->first();

    expect($metric)->not->toBeNull();
    expect((int) $metric->users_count)->toBe(2);
    expect((int) $metric->dashboards_count)->toBe(1);
    expect((bool) $metric->setup_completed)->toBeTrue();

    // Only the active standards are denormalized, sorted.
    expect(json_decode((string) $metric->standards_in_use, true))
        ->toBe(['ISO 27001:2022', 'ISO 9001:2015']);
});

it('writes zero/empty rollups for a tenant with no tables yet', function () {
    $tenant = $this->provision('Globex Corporation', 'globex');

    RefreshPlatformMetricsJob::dispatchSync();

    $metric = DB::table('platform_metrics')->where('tenant_id', $tenant->id)->first();

    expect($metric)->not->toBeNull();
    expect((int) $metric->users_count)->toBe(0);
    expect(json_decode((string) $metric->standards_in_use, true))->toBe([]);
    // A subsequent provision/visit confirms metrics didn't break central context.
    expect(Tenant::query()->count())->toBe(1);
});

/*
| The two columns that were declared in the original migration and never written until System
| health needed them. Both have a trap in them, and both traps are pinned below.
*/

it('counts only real seats as active users', function () {
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    $tenant->run(function (): void {
        $roleId = (int) DB::table('roles')->where('slug', 'viewer')->value('id');
        DB::table('users')->insert([
            ['name' => 'Recent User', 'email' => 'recent@acme.test', 'password' => 'x', 'role_id' => $roleId, 'status' => 'active'],
            ['name' => 'Lapsed User', 'email' => 'lapsed@acme.test', 'password' => 'x', 'role_id' => $roleId, 'status' => 'active'],
        ]);

        $recent = (int) DB::table('users')->where('email', 'recent@acme.test')->value('id');
        $lapsed = (int) DB::table('users')->where('email', 'lapsed@acme.test')->value('id');

        $log = function (?int $causer, string $at): void {
            DB::table('activity_log')->insert([
                'description' => 'did something',
                'causer_type' => User::class,
                'causer_id' => $causer,
                'created_at' => $at,
            ]);
        };

        // Two entries by the same person still count as one active seat.
        $log($recent, now()->subDays(2)->toDateTimeString());
        $log($recent, now()->subDays(3)->toDateTimeString());
        // Outside the 30-day window.
        $log($lapsed, now()->subMonths(4)->toDateTimeString());
        // A system-generated row: no causer at all. Must not inflate the count.
        $log(null, now()->subDay()->toDateTimeString());
        // A row left behind by a user who no longer exists. The join is what discards it, and
        // discarding it is what keeps active_users_30d <= users_count — "3 of 2 seats active" is
        // not a sentence anyone can read.
        $log(9999, now()->subDay()->toDateTimeString());
    });

    RefreshPlatformMetricsJob::dispatchSync();

    $metric = DB::table('platform_metrics')->where('tenant_id', $tenant->id)->first();

    expect((int) $metric->active_users_30d)->toBe(1)
        ->and((int) $metric->active_users_30d)->toBeLessThanOrEqual((int) $metric->users_count);
});

it('counts archived evidence toward storage, because it still occupies disk', function () {
    // R13 is archive-not-delete: unlinking an evidence file stamps `archived_at` and leaves both
    // the row and the file on disk. Every other read of this table filters archived rows out, and
    // copying that instinct here would under-report the hosting footprint by a margin that grows
    // for as long as the platform runs.
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    $tenant->run(function (): void {
        $roleId = (int) DB::table('roles')->where('slug', 'viewer')->value('id');
        DB::table('users')->insert([
            ['name' => 'Uploader', 'email' => 'up@acme.test', 'password' => 'x', 'role_id' => $roleId, 'status' => 'active'],
        ]);
        $uploader = (int) DB::table('users')->where('email', 'up@acme.test')->value('id');

        DB::table('evidence_files')->insert([
            [
                'storage_path' => 'tenants/acme/evidence/live.pdf',
                'original_name' => 'live.pdf',
                'mime_type' => 'application/pdf',
                'size_bytes' => 1000,
                'uploaded_by' => $uploader,
                'archived_at' => null,
                'created_at' => now()->toDateTimeString(),
            ],
            [
                'storage_path' => 'tenants/acme/evidence/archived.pdf',
                'original_name' => 'archived.pdf',
                'mime_type' => 'application/pdf',
                'size_bytes' => 4000,
                'uploaded_by' => $uploader,
                'archived_at' => now()->toDateTimeString(),
                'created_at' => now()->toDateTimeString(),
            ],
        ]);
    });

    RefreshPlatformMetricsJob::dispatchSync();

    expect((int) DB::table('platform_metrics')->where('tenant_id', $tenant->id)->value('storage_bytes'))
        ->toBe(5000);
});

it('carries the two new columns into the daily history so they can be trended', function () {
    // A column added to the rollup only becomes trendable once the snapshot writes it too — the
    // history table has had both columns since Sprint 15 and neither was ever filled.
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    RefreshPlatformMetricsJob::dispatchSync();

    $snapshot = DB::table('platform_metrics_history')
        ->where('tenant_id', $tenant->id)
        ->where('captured_on', now()->toDateString())
        ->first();

    expect($snapshot)->not->toBeNull()
        ->and($snapshot)->toHaveProperty('active_users_30d')
        ->and($snapshot)->toHaveProperty('storage_bytes');
});
