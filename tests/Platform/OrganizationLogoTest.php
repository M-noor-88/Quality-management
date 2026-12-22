<?php

declare(strict_types=1);

use App\Modules\Tenancy\Support\OrganizationLogo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Organization logos.
|
| Stored on the private disk and served through the app rather than from public/storage — see
| OrganizationLogo's class docblock for why. The tests that matter here are the ones about *access*
| and *not accumulating files*: a logo route that leaks across the consultant scope would expose a
| client relationship, and a replace path that forgets the old file leaks disk forever.
*/

beforeEach(function () {
    Storage::fake('local');
});

it('stores a logo and serves it back', function () {
    $tenant = $this->provision('Acme Manufacturing', 'acme');
    $super = $this->superAdmin();

    $this->actingAsPlatform($super)
        ->post('http://localhost/organizations/acme/logo', [
            'logo' => UploadedFile::fake()->image('acme.png', 400, 400),
        ])
        ->assertRedirect();

    expect(OrganizationLogo::path($tenant->fresh()))->not->toBeNull();

    $this->actingAsPlatform($super)
        ->get('http://localhost/organizations/acme/logo')
        ->assertOk();
});

it('replaces rather than accumulates', function () {
    // The extension is part of the stored path, so a PNG replacing a JPEG would otherwise leave the
    // JPEG on disk forever — a slow leak with nothing to ever clean it up.
    $tenant = $this->provision('Acme Manufacturing', 'acme');
    $super = $this->superAdmin();

    $this->actingAsPlatform($super)->post('http://localhost/organizations/acme/logo', [
        'logo' => UploadedFile::fake()->image('first.jpg', 200, 200),
    ]);

    $first = OrganizationLogo::path($tenant->fresh());

    $this->actingAsPlatform($super)->post('http://localhost/organizations/acme/logo', [
        'logo' => UploadedFile::fake()->image('second.png', 200, 200),
    ]);

    $second = OrganizationLogo::path($tenant->fresh());

    expect($second)->not->toBe($first)
        ->and(Storage::disk('local')->exists($first))->toBeFalse()
        ->and(Storage::disk('local')->exists($second))->toBeTrue();
});

it('removes the file and the attribute together', function () {
    $tenant = $this->provision('Acme Manufacturing', 'acme');
    $super = $this->superAdmin();

    $this->actingAsPlatform($super)->post('http://localhost/organizations/acme/logo', [
        'logo' => UploadedFile::fake()->image('acme.png', 200, 200),
    ]);

    $path = OrganizationLogo::path($tenant->fresh());

    $this->actingAsPlatform($super)->delete('http://localhost/organizations/acme/logo')->assertRedirect();

    expect(OrganizationLogo::path($tenant->fresh()))->toBeNull()
        ->and(Storage::disk('local')->exists($path))->toBeFalse();
});

it('rejects an SVG', function () {
    // An SVG is a script container, and this one would be served same-origin behind the Console's
    // own session. Laravel's `image` rule accepts SVG, which is exactly why the rule is `mimes`.
    $this->provision('Acme Manufacturing', 'acme');

    $this->actingAsPlatform($this->superAdmin())
        ->post('http://localhost/organizations/acme/logo', [
            'logo' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'),
        ])
        ->assertSessionHasErrors('logo');
});

it('rejects a file that is not an image at all', function () {
    $this->provision('Acme Manufacturing', 'acme');

    $this->actingAsPlatform($this->superAdmin())
        ->post('http://localhost/organizations/acme/logo', [
            'logo' => UploadedFile::fake()->create('payload.php', 10, 'text/plain'),
        ])
        ->assertSessionHasErrors('logo');
});

it('rejects an image past the size cap', function () {
    $this->provision('Acme Manufacturing', 'acme');

    $this->actingAsPlatform($this->superAdmin())
        ->post('http://localhost/organizations/acme/logo', [
            'logo' => UploadedFile::fake()->create('huge.png', OrganizationLogo::MAX_KILOBYTES + 1, 'image/png'),
        ])
        ->assertSessionHasErrors('logo');
});

it('forbids a consultant from changing a logo', function () {
    $tenant = $this->provision('Acme Manufacturing', 'acme');
    $consultant = $this->consultant();
    $consultant->assignedTenants()->attach($tenant->getKey());

    $this->actingAsPlatform($consultant)
        ->post('http://localhost/organizations/acme/logo', [
            'logo' => UploadedFile::fake()->image('acme.png', 200, 200),
        ])
        ->assertForbidden();
});

it('lets an assigned consultant read the logo but not an unassigned one', function () {
    // The logo route is behind the same scope check as the rest of the profile: which clients a
    // consultant serves is itself confidential, so a readable logo would leak the relationship.
    $tenant = $this->provision('Acme Manufacturing', 'acme');
    $this->provision('Beta Foods', 'beta');

    $this->actingAsPlatform($this->superAdmin())->post('http://localhost/organizations/acme/logo', [
        'logo' => UploadedFile::fake()->image('acme.png', 200, 200),
    ]);

    $consultant = $this->consultant();
    $consultant->assignedTenants()->attach($tenant->getKey());

    $this->actingAsPlatform($consultant)
        ->get('http://localhost/organizations/acme/logo')
        ->assertOk();

    $this->actingAsPlatform($consultant)
        ->get('http://localhost/organizations/beta/logo')
        ->assertForbidden();
});

it('404s rather than 500s when the row points at a file that is gone', function () {
    // A restored database with an unrestored storage/ directory. The index guards this by checking
    // the disk before emitting a URL; the route has to survive being hit directly anyway.
    $tenant = $this->provision('Acme Manufacturing', 'acme');
    $super = $this->superAdmin();

    $this->actingAsPlatform($super)->post('http://localhost/organizations/acme/logo', [
        'logo' => UploadedFile::fake()->image('acme.png', 200, 200),
    ]);

    Storage::disk('local')->delete(OrganizationLogo::path($tenant->fresh()));

    $this->actingAsPlatform($super)
        ->get('http://localhost/organizations/acme/logo')
        ->assertNotFound();
});

it('keeps an organization with no logo out of the shared map entirely', function () {
    // The index payload deliberately carries no `logoUrl`. Every surface resolves the mark from the
    // shared `orgLogos` map instead (see OrgLogoMap), and a client without one is *absent* from
    // that map rather than present with a null — so `OrgAvatar` draws the monogram.
    $this->provision('Acme Manufacturing', 'acme');

    $this->actingAsPlatform($this->superAdmin())
        ->get('http://localhost/organizations')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->missing('organizations.0.logoUrl')
            ->where('orgLogos', []));
});
