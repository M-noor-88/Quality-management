<?php

declare(strict_types=1);

namespace App\Shared\Http\Controllers;

use App\Shared\Enums\HealthStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Liveness/readiness probe (Arch §16.2): reports reachability of the core
 * dependencies. Returns 200 only when every dependency is reachable, 503
 * otherwise — so an upstream load balancer can route on it.
 */
final class HealthController
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->reachable($this->pingDatabase(...)),
            'redis' => $this->reachable($this->pingRedis(...)),
            'storage' => $this->reachable($this->pingStorage(...)),
        ];

        $healthy = ! in_array(false, $checks, true);

        return response()->json([
            'status' => ($healthy ? HealthStatus::Ok : HealthStatus::Degraded)->value,
            'checks' => $checks,
            'timestamp' => now()->toIso8601String(),
        ], $healthy ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE);
    }

    /**
     * @param  callable():void  $probe
     */
    private function reachable(callable $probe): bool
    {
        try {
            $probe();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function pingDatabase(): void
    {
        DB::connection()->select('select 1');
    }

    private function pingRedis(): void
    {
        // phpredis ping() returns true; predis returns '+PONG'. We only care
        // that the round-trip did not throw.
        Redis::connection()->ping();
    }

    private function pingStorage(): void
    {
        $disk = Storage::disk((string) config('filesystems.default'));
        $probe = 'health/.probe-'.now()->getTimestampMs();

        $disk->put($probe, 'ok');
        $disk->delete($probe);
    }
}
