<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\Tenancy\Http\Middleware\EnsureTenantIsActive;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Stancl\Tenancy\Middleware\InitializeTenancyBySubdomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/**
 * Splits central from tenant routing (Arch §3). Central UI routes are
 * domain-constrained to the central domains, so a tenant subdomain
 * (`acme.localhost`) can only ever match the tenant routes — deterministic,
 * independent of registration order. `/health` stays universal in web.php.
 */
class RouteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Central routes — one registration per central domain (registered first).
        // Platform Console + the design-system page; both are domain-constrained so a
        // tenant subdomain can only ever match the tenant routes below.
        foreach ((array) config('tenancy.central_domains') as $domain) {
            Route::middleware('web')
                ->domain((string) $domain)
                ->group(base_path('routes/platform.php'));

            Route::middleware('web')
                ->domain((string) $domain)
                ->group(base_path('routes/central.php'));
        }

        // Tenant routes — subdomain-identified, blocked on central domains, active-only.
        Route::middleware([
            'web',
            InitializeTenancyBySubdomain::class,
            PreventAccessFromCentralDomains::class,
            EnsureTenantIsActive::class,
        ])->group(base_path('routes/tenant.php'));
    }
}
