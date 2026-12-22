<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Middleware;

use App\Modules\Access\Models\User;
use App\Modules\Access\Services\RbacGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route-level RBAC: `->middleware('rbac:view_dashboard')`. Gates the action server-side
 * (R-4) — UI hiding is never the control. Department-scoped routes (Sprint 4+) will pass
 * the bound department; here the global permission form is used.
 */
final class EnforceRbac
{
    public function __construct(private readonly RbacGate $gate) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        abort_if($user === null, Response::HTTP_UNAUTHORIZED);
        abort_unless($this->gate->allows($user, $permission), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
