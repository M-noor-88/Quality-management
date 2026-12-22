<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Modules\Access\Http\Middleware\EnforceRbac;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Stancl\Tenancy\Contracts\TenantCouldNotBeIdentifiedException;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        // Unauthenticated platform-guard requests land on the central login page.
        // (Platform routes are registered per central domain and therefore unnamed,
        // so we redirect to a path, not a route name.)
        $middleware->redirectGuestsTo(fn (): string => '/login');

        // Route-level RBAC: ->middleware('rbac:<permission>') (Access module).
        $middleware->alias(['rbac' => EnforceRbac::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // An unknown/missing tenant subdomain → a friendly Inertia 404 page.
        $exceptions->render(function (TenantCouldNotBeIdentifiedException $e, Request $request) {
            return Inertia::render('Tenant/NotFound')
                ->toResponse($request)
                ->setStatusCode(Response::HTTP_NOT_FOUND);
        });
    })->create();
