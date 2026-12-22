<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Providers;

use App\Modules\Tenancy\Console\ProvisionTenantCommand;
use App\Modules\Tenancy\Console\RefreshPlatformMetricsCommand;
use App\Shared\Providers\ModuleServiceProvider;

/**
 * Tenancy module (central context): organization lifecycle, provisioning,
 * activation/suspension, platform admins. Lifecycle events live in
 * App\Providers\TenancyEventsServiceProvider; routing in App\Providers\RouteServiceProvider.
 */
class TenancyServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([
                ProvisionTenantCommand::class,
                RefreshPlatformMetricsCommand::class,
            ]);
        }
    }
}
