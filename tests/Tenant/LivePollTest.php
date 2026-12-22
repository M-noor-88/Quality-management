<?php

declare(strict_types=1);

use App\Http\Middleware\HandleInertiaRequests;
use Tests\Support\FindingsBuilder;

/*
| Sprint 19 — live polling is an Inertia partial reload of just the named props (decision C5, no
| WebSockets). These assert the hot endpoints honour `X-Inertia-Partial-Data`, returning only the
| requested prop so a 30–60s refresh stays cheap (no full page payload, no N+1 of the rest). A partial
| reload is a JSON Inertia response ({component, props, url, version}), so we assert on the JSON body.
*/

/**
 * The headers Inertia sends on a partial reload of `$component`, requesting only `$only`. The asset
 * version must match or Inertia answers 409 (asks for a full reload), so we resolve it the same way
 * the middleware does.
 *
 * @return array<string, string>
 */
function partialHeaders(string $component, string $only): array
{
    $version = (string) app(HandleInertiaRequests::class)->version(request());

    return [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => $version,
        'X-Inertia-Partial-Component' => $component,
        'X-Inertia-Partial-Data' => $only,
    ];
}

it('partial-reloads only the KPIs on the findings index', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');
    $this->tenant->run(fn () => FindingsBuilder::open($admin, ['title' => 'NC-1']));

    $response = $this->actingAsTenant($admin)
        ->get('http://acme.localhost/findings', partialHeaders('Findings/Index', 'kpis'));

    $response->assertOk();
    $props = $response->json('props');

    expect($response->json('component'))->toBe('Findings/Index');
    expect($props)->toHaveKey('kpis');       // the polled prop is present
    expect($props)->not->toHaveKey('findings'); // the rest of the page is not re-sent
});

it('partial-reloads only the overview on the org home', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $response = $this->actingAsTenant($admin)
        ->get('http://acme.localhost/dashboard', partialHeaders('Tenant/Dashboard', 'overview'));

    $response->assertOk();
    $props = $response->json('props');

    expect($props)->toHaveKey('overview');
    expect($props)->not->toHaveKey('pinned');
});

it('partial-reloads only the tasks queue', function () {
    $admin = $this->makeUser('admin', email: 'admin@acme.test');

    $response = $this->actingAsTenant($admin)
        ->get('http://acme.localhost/tasks', partialHeaders('Tasks/Index', 'kpis'));

    $response->assertOk();
    $props = $response->json('props');

    expect($props)->toHaveKey('kpis');
    expect($props)->not->toHaveKey('tasks');
});
