<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Jobs;

use App\Modules\Access\Actions\SeedTenantRolesAction;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Provisions a tenant's PostgreSQL schema. Every step is idempotent so the job is
 * safe to retry or re-dispatch (Sprint 1 DoD):
 *   1. create the schema if absent,
 *   2. run the tenant migrations (skips already-applied),
 *   3. seed the 5 roles (idempotent),
 *   4. initialize the `settings` singleton.
 *
 * ShouldBeUnique by tenant id prevents two concurrent provision runs for one tenant.
 */
final class ProvisionTenantJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly Tenant $tenant) {}

    public function uniqueId(): string
    {
        return (string) $this->tenant->getTenantKey();
    }

    public function handle(): void
    {
        $manager = $this->tenant->database()->manager();
        $schema = $this->tenant->database()->getName();

        if (! $manager->databaseExists($schema)) {
            $manager->createDatabase($this->tenant);
        }

        Artisan::call('tenants:migrate', [
            '--tenants' => [(string) $this->tenant->getTenantKey()],
        ]);

        // Seed roles + the settings singleton inside the tenant schema (idempotent).
        $this->tenant->run(function (): void {
            app(SeedTenantRolesAction::class)->execute();

            DB::statement(
                'INSERT INTO settings (id, created_at, updated_at) VALUES (1, now(), now()) ON CONFLICT (id) DO NOTHING'
            );
        });
    }
}
