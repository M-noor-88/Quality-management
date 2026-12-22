<?php

declare(strict_types=1);

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\DB;

/*
| AC-5 — physical tenant isolation. The whole product depends on this: a tenant
| can neither read nor write another tenant's data. Proven two ways below.
*/

it('isolates tenant data at the schema level — raw read and write probing', function () {
    $a = $this->provision('Acme', 'acme');
    $b = $this->provision('Globex', 'globex');

    // Write a secret object into tenant A's schema.
    tenancy()->initialize($a);
    DB::statement('CREATE TABLE secret (val text NOT NULL)');
    DB::table('secret')->insert(['val' => 'A-only']);
    expect(DB::table('secret')->pluck('val')->all())->toBe(['A-only']);
    tenancy()->end();

    // Tenant B cannot READ A's table — it does not exist in B's schema.
    tenancy()->initialize($b);
    expect(DB::selectOne("SELECT to_regclass('secret') AS t")->t)->toBeNull();

    // B's own writes stay in B's schema (cannot WRITE into A).
    DB::statement('CREATE TABLE secret (val text NOT NULL)');
    DB::table('secret')->insert(['val' => 'B-only']);
    expect(DB::table('secret')->pluck('val')->all())->toBe(['B-only']);
    tenancy()->end();

    // A is untouched by B's activity.
    tenancy()->initialize($a);
    expect(DB::table('secret')->pluck('val')->all())->toBe(['A-only']);
    tenancy()->end();

    // The two schemas are distinct namespaces.
    $schemas = collect(DB::select(
        "SELECT nspname FROM pg_namespace WHERE nspname IN ('tenant_acme', 'tenant_globex')"
    ))->pluck('nspname');
    expect($schemas)->toContain('tenant_acme')->toContain('tenant_globex');
});

it('isolates tenant data over HTTP — a write via one subdomain is invisible to another', function () {
    $this->withoutMiddleware(VerifyCsrfToken::class);
    $this->provision('Acme', 'acme');
    $this->provision('Globex', 'globex');

    // Write through Acme's subdomain.
    $this->post('http://acme.localhost/__tenant/probe', ['value' => 'acme-secret'])->assertOk();

    $acme = $this->getJson('http://acme.localhost/__tenant/probe')->assertOk()->json();
    $globex = $this->getJson('http://globex.localhost/__tenant/probe')->assertOk()->json();

    expect($acme['values'])->toBe(['acme-secret'])
        ->and($globex['values'])->toBe([]) // Globex never sees Acme's write
        ->and($acme['tenant'])->not->toBe($globex['tenant']);
});
