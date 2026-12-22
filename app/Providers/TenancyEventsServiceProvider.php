<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Stancl\JobPipeline\JobPipeline;
use Stancl\Tenancy\Events;
use Stancl\Tenancy\Jobs;
use Stancl\Tenancy\Listeners;
use Stancl\Tenancy\Middleware;

/**
 * Wires stancl/tenancy lifecycle events (adapted from the published provider).
 *
 * QMS difference: the automatic `TenantCreated` → CreateDatabase/MigrateDatabase
 * pipeline is intentionally **empty** — provisioning runs through our explicit,
 * idempotent ProvisionTenantJob instead (Sprint 1 plan). Tenant routing lives in
 * RouteServiceProvider (domain-constrained), not here.
 */
class TenancyEventsServiceProvider extends ServiceProvider
{
    /**
     * @return array<class-string, array<int, mixed>>
     */
    public function events(): array
    {
        return [
            // Provisioning is driven by ProvisionTenantJob — not the automatic pipeline.
            Events\TenantCreated::class => [],

            // Drop the tenant's schema when the tenant is deleted (clean teardown).
            Events\TenantDeleted::class => [
                JobPipeline::make([
                    Jobs\DeleteDatabase::class,
                ])->send(fn (Events\TenantDeleted $event) => $event->tenant)->shouldBeQueued(false),
            ],

            // Essential: run/revert the tenancy bootstrappers on every (de)initialization.
            Events\TenancyInitialized::class => [
                Listeners\BootstrapTenancy::class,
            ],
            Events\TenancyEnded::class => [
                Listeners\RevertToCentralContext::class,
            ],

            Events\SyncedResourceSaved::class => [
                Listeners\UpdateSyncedResource::class,
            ],
        ];
    }

    public function boot(): void
    {
        foreach ($this->events() as $event => $listeners) {
            foreach ($listeners as $listener) {
                if ($listener instanceof JobPipeline) {
                    $listener = $listener->toListener();
                }

                Event::listen($event, $listener);
            }
        }

        $this->makeTenancyMiddlewareHighestPriority();
    }

    /**
     * Ensure tenancy identification middleware runs before other route middleware.
     */
    private function makeTenancyMiddlewareHighestPriority(): void
    {
        $tenancyMiddleware = [
            Middleware\PreventAccessFromCentralDomains::class,
            Middleware\InitializeTenancyByDomain::class,
            Middleware\InitializeTenancyBySubdomain::class,
            Middleware\InitializeTenancyByDomainOrSubdomain::class,
            Middleware\InitializeTenancyByPath::class,
            Middleware\InitializeTenancyByRequestData::class,
        ];

        foreach (array_reverse($tenancyMiddleware) as $middleware) {
            $this->app[Kernel::class]->prependToMiddlewarePriority($middleware);
        }
    }
}
