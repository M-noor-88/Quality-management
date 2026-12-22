<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Console;

use App\Modules\Tenancy\Actions\ProvisionTenantAction;
use Illuminate\Console\Command;

final class ProvisionTenantCommand extends Command
{
    protected $signature = 'app:provision-tenant {name} {slug} {--standard=}';

    protected $description = 'Provision a new tenant: create its PostgreSQL schema and run tenant migrations.';

    public function handle(ProvisionTenantAction $action): int
    {
        $tenant = $action->execute(
            (string) $this->argument('name'),
            (string) $this->argument('slug'),
            $this->option('standard') !== null ? (string) $this->option('standard') : null,
            sync: true,
        );

        $this->info("Provisioned tenant '{$tenant->slug}' → schema '{$tenant->schema_name}'.");

        return self::SUCCESS;
    }
}
