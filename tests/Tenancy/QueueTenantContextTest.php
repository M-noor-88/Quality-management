<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Redis;
use Tests\Support\TenantContextProbeJob;

/*
| A classic multi-tenant failure mode: a queued job losing its tenant context.
| stancl serializes the tenant into the job payload and restores it on handle.
| We dispatch onto a real (redis) queue, run a worker, and check the context.
*/

beforeEach(function () {
    config(['queue.default' => 'redis']);
    Redis::del(TenantContextProbeJob::RESULT_KEY);

    // The redis queue persists across runs; clear stale jobs so the single-job worker
    // (`--once`) processes the job this test dispatches, not a leftover one.
    Redis::del('queues:default', 'queues:default:reserved', 'queues:default:delayed', 'queues:default:notify');
});

function probeResult(): array
{
    /** @var string|null $raw */
    $raw = Redis::get(TenantContextProbeJob::RESULT_KEY);

    return json_decode((string) $raw, true);
}

it('runs a queued job under the dispatching tenant search_path', function () {
    $a = $this->provision('Acme', 'acme');

    tenancy()->initialize($a);
    TenantContextProbeJob::dispatch();
    tenancy()->end();

    $this->artisan('queue:work', ['connection' => 'redis', '--once' => true, '--stop-when-empty' => true]);

    $result = probeResult();
    expect($result['tenant_id'])->toBe($a->id)
        ->and($result['schema'])->toBe('tenant_acme');
});

it('runs a centrally dispatched job with no tenant', function () {
    $this->provision('Acme', 'acme');

    // Dispatched from the central context (no tenant initialized).
    TenantContextProbeJob::dispatch();

    $this->artisan('queue:work', ['connection' => 'redis', '--once' => true, '--stop-when-empty' => true]);

    $result = probeResult();
    expect($result['tenant_id'])->toBeNull()
        ->and($result['schema'])->toBe('public');
});
