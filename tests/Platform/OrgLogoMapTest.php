<?php

declare(strict_types=1);

use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Support\OrgLogoMap;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| The shared slug => logo-URL map.
|
| It is shared with *every* Console response, which is what lets any page render a client's mark
| without its own payload carrying one. That reach is also the risk: the map is keyed by slug, and a
| slug names a real client, so an unscoped map would hand a consultant the firm's whole client list
| on every page load. These tests pin the scope and the two "the file is gone" paths.
*/

beforeEach(function () {
    Storage::fake('local');
});

/**
 * Give a tenant a logo the way the controller does.
 *
 * Reuses the super admin if one already exists: `superAdmin()` is a plain `create()` on a unique
 * email, so calling this twice in a test — which the scoping test has to, for two clients — would
 * otherwise die on a constraint violation rather than on anything to do with logos.
 */
function uploadLogo(string $slug): void
{
    $admin = PlatformUser::query()->where('role', 'super_admin')->first() ?? test()->superAdmin();

    test()->actingAsPlatform($admin)
        ->post("http://localhost/organizations/{$slug}/logo", [
            'logo' => UploadedFile::fake()->image('mark.png', 200, 200),
        ]);
}

it('is empty when nobody has uploaded a logo', function () {
    $this->provision('Acme Manufacturing', 'acme');

    expect(OrgLogoMap::forUser($this->superAdmin()))->toBe([]);
});

it('gives a super admin every organization that has one', function () {
    $this->provision('Acme Manufacturing', 'acme');
    $this->provision('Beta Foods', 'beta');
    uploadLogo('acme');

    $map = OrgLogoMap::forUser(existingSuperAdmin());

    expect($map)->toHaveKey('acme')
        // Only tenants that carry one — a client with no logo is absent, not mapped to null.
        ->and($map)->not->toHaveKey('beta')
        ->and($map['acme'])->toStartWith('/organizations/acme/logo?v=');
});

it('never leaks a client a consultant does not serve', function () {
    // The slug names a real organization, so an unscoped map would disclose the firm's client list
    // to every consultant on every page load — the same thing CoverageData and the audit feed guard.
    $acme = $this->provision('Acme Manufacturing', 'acme');
    $this->provision('Beta Foods', 'beta');

    uploadLogo('acme');
    uploadLogo('beta');

    $consultant = $this->consultant();
    $consultant->assignedTenants()->attach($acme->getKey());

    $map = OrgLogoMap::forUser($consultant);

    expect($map)->toHaveKey('acme')
        ->and($map)->not->toHaveKey('beta');
});

it('omits a client whose file has gone rather than publishing a URL that 404s', function () {
    // A restored database with an unrestored storage/ directory. Publishing the URL anyway would
    // give every page a broken image, which reads as a bug in the page rather than a missing backup.
    $this->provision('Acme Manufacturing', 'acme');
    uploadLogo('acme');

    Storage::disk('local')->deleteDirectory('org-logos');

    expect(OrgLogoMap::forUser(existingSuperAdmin()))->toBe([]);
});

it('is shared with every Console page, not just the organizations index', function () {
    // The whole point of the map: a page that knows nothing about logos still renders them.
    $this->provision('Acme Manufacturing', 'acme');
    uploadLogo('acme');

    $this->actingAsPlatform(existingSuperAdmin())
        ->get('http://localhost/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('orgLogos.acme'));
});

it('sends no map at all to a request with no platform user', function () {
    $this->get('http://localhost/login')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('orgLogos', null));
});

/**
 * The super admin `uploadLogo()` already created. Calling `superAdmin()` a second time would
 * collide on the unique email, which is a slow way to learn the helper is not idempotent.
 */
function existingSuperAdmin(): PlatformUser
{
    return PlatformUser::query()->where('role', 'super_admin')->firstOrFail();
}
