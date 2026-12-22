<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Access\Actions\CreateUserAction;
use App\Modules\Access\Enums\RoleSlug;
use App\Modules\Access\Models\Role;
use App\Modules\Access\Models\User;
use App\Modules\Tenancy\Actions\ProvisionTenantAction;
use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Database\Seeder;

/**
 * Two demo tenants for local verification, each with a ready-to-use admin so you can sign
 * in immediately (Sprint 3): visit acme.localhost / globex.localhost and log in with
 * admin@<slug>.test / password. Provisions synchronously so the schemas exist at once.
 */
class DemoTenantsSeeder extends Seeder
{
    /** @var list<array{0: string, 1: string, 2: string}> */
    private const TENANTS = [
        ['Acme Manufacturing', 'acme', 'ISO 9001:2015'],
        ['Globex Corporation', 'globex', 'ISO 27001:2022'],
    ];

    public function run(ProvisionTenantAction $action): void
    {
        foreach (self::TENANTS as [$name, $slug, $standard]) {
            $tenant = $action->execute($name, $slug, $standard, sync: true);
            $this->seedAdmin($tenant, $slug);
            $this->command->info("Provisioned {$tenant->slug} — admin@{$slug}.test / password");
        }
    }

    private function seedAdmin(Tenant $tenant, string $slug): void
    {
        $tenant->run(function () use ($slug): void {
            if (User::query()->where('email', "admin@{$slug}.test")->exists()) {
                return;
            }

            $adminRoleId = (int) Role::query()->where('slug', RoleSlug::Admin->value)->value('id');

            app(CreateUserAction::class)->execute(
                'Org Administrator',
                "admin@{$slug}.test",
                'password',
                $adminRoleId,
            );
        });
    }
}
