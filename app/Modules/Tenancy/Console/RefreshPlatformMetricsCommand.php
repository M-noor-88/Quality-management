<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Console;

use App\Modules\Tenancy\Jobs\RefreshPlatformMetricsJob;
use Illuminate\Console\Command;

/**
 * Manually refresh the platform dashboard rollups (the scheduler runs this hourly).
 */
final class RefreshPlatformMetricsCommand extends Command
{
    protected $signature = 'platform:refresh-metrics';

    protected $description = 'Recompute per-tenant rollups in platform_metrics';

    public function handle(): int
    {
        RefreshPlatformMetricsJob::dispatchSync();

        $this->info('Platform metrics refreshed.');

        return self::SUCCESS;
    }
}
