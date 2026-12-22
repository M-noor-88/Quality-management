<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Middleware;

use App\Modules\Tenancy\Enums\TenantStatus;
use App\Modules\Tenancy\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects requests to a tenant that is not Active (suspended/archived) — R-25, Anchor §5.2.
 * Runs after tenancy is initialized, so the tenant is resolvable.
 */
final class EnsureTenantIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Tenant|null $tenant */
        $tenant = tenant();

        if ($tenant !== null && $tenant->status !== TenantStatus::Active) {
            return Inertia::render('Tenant/Suspended', [
                'tenant' => ['name' => $tenant->name],
                'status' => $tenant->status->value,
            ])->toResponse($request)->setStatusCode(Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
