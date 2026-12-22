<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

/**
 * Records the tenant + active PostgreSQL schema it was executed under, into Redis,
 * so a test can assert a queued job ran in the correct tenant context after being
 * serialized to the queue and deserialized by a worker (Sprint 1 queue test).
 */
class TenantContextProbeJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public const RESULT_KEY = 'qms:test:tenant-probe';

    public function handle(): void
    {
        Redis::set(self::RESULT_KEY, (string) json_encode([
            'tenant_id' => tenant('id'),
            'schema' => DB::selectOne('SELECT current_schema() AS s')->s,
        ]));
    }
}
