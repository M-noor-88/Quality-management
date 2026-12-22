<?php

declare(strict_types=1);

use App\Modules\Tenancy\Enums\PlatformAuditAction;
use App\Modules\Tenancy\Models\PlatformAuditLog;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Support\PlatformSettingsData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/*
| Account (/settings) — your own Console sign-in, and who else can reach the platform.
|
| The page exists because CreateConsultantAction issues a one-time password for a super admin to
| relay by hand and nothing could ever replace it. These tests pin the three things that makes
| load-bearing: a staff member can only ever edit themselves, an email change is gated on the
| current password, and the "never changed" claim is derived from the audit trail rather than
| assumed. The last one is the claim most likely to rot, so it is tested from both sides.
*/

/** Record a password change the way the controller does — the trail is the only source for it. */
function passwordChangedAt(PlatformUser $user, string $at): void
{
    // platform_audit_logs is append-only at the database, so a past timestamp has to be carried on
    // the INSERT — there is no back-dating pass afterwards (§5 rule 23).
    DB::table('platform_audit_logs')->insert([
        'platform_user_id' => $user->getKey(),
        'tenant_id' => null,
        'action' => PlatformAuditAction::ChangedPassword->value,
        'properties' => null,
        'ip_address' => '203.0.113.9',
        'created_at' => $at,
    ]);
}

// ── Access ──────────────────────────────────────────────────────────────────────────────────

it('is reachable by a consultant, not only by a super admin', function () {
    // The rail had this entry flagged superAdminOnly, which would have hidden the password form
    // from the only people who cannot otherwise change their password.
    $this->actingAsPlatform($this->consultant())
        ->get('http://localhost/settings')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Platform/Settings/Index')->has('settings'));
});

it('withholds the staff roster from a consultant in the payload, not just in the view', function () {
    $this->consultant();
    $super = $this->superAdmin();

    expect(PlatformSettingsData::build(PlatformUser::query()->where('role', 'consultant')->firstOrFail())['staff'])
        ->toBeNull()
        ->and(PlatformSettingsData::build($super)['staff'])->not->toBeNull();
});

it('requires a signed-in staff member', function () {
    $this->get('http://localhost/settings')->assertRedirect();
});

// ── Scope ───────────────────────────────────────────────────────────────────────────────────

it('counts the whole portfolio for a super admin and only assignments for a consultant', function () {
    $a = $this->provision('Acme Manufacturing', 'acme');
    $this->provision('Beta Foods', 'beta');

    $consultant = $this->consultant();
    $consultant->assignedTenants()->attach($a->getKey());

    $scope = PlatformSettingsData::build($consultant)['scope'];

    expect($scope['isSuperAdmin'])->toBeFalse()
        ->and($scope['organizations'])->toBe(1)
        ->and($scope['clients'])->toHaveCount(1)
        ->and($scope['clients'][0]['slug'])->toBe('acme');

    $superScope = PlatformSettingsData::build($this->superAdmin())['scope'];

    expect($superScope['isSuperAdmin'])->toBeTrue()
        ->and($superScope['organizations'])->toBe(2)
        // Null, not an empty list: a super admin reaches every client without an assignment, and
        // `[]` would render as "you have none".
        ->and($superScope['clients'])->toBeNull();
});

it('excludes archived clients from the scope count, matching every other Console figure', function () {
    $a = $this->provision('Acme Manufacturing', 'acme');
    $b = $this->provision('Beta Foods', 'beta');

    DB::table('tenants')->where('id', $b->getKey())->update(['status' => 'archived']);

    expect(PlatformSettingsData::build($this->superAdmin())['scope']['organizations'])->toBe(1);

    $consultant = $this->consultant();
    $consultant->assignedTenants()->attach([$a->getKey(), $b->getKey()]);

    expect(PlatformSettingsData::build($consultant)['scope']['organizations'])->toBe(1);
});

// ── The "never changed" claim ───────────────────────────────────────────────────────────────

it('reports a password as never changed when no audit row exists', function () {
    expect(PlatformSettingsData::build($this->superAdmin())['security'])
        ->toMatchArray(['passwordChangedAt' => null, 'passwordAgeDays' => null]);
});

it('reports the date once a change has been recorded', function () {
    $user = $this->superAdmin();
    passwordChangedAt($user, now()->subDays(4)->toDateTimeString());

    $security = PlatformSettingsData::build($user)['security'];

    expect($security['passwordChangedAt'])->not->toBeNull()
        // Calendar days, not instants (§5 rule 19) — an instant subtraction truncates and reads 3.
        ->and($security['passwordAgeDays'])->toBe(4);
});

it('does not read another account\'s password change as yours', function () {
    $mine = $this->superAdmin();
    $theirs = $this->consultant();

    passwordChangedAt($theirs, now()->toDateTimeString());

    expect(PlatformSettingsData::build($mine)['security']['passwordChangedAt'])->toBeNull();
});

it('states the limitations it cannot deliver rather than omitting them', function () {
    // Both are false and *present*. Omitting them would let the UI quietly imply a "sign out
    // everywhere" button and an email reset, neither of which exists.
    $security = PlatformSettingsData::build($this->superAdmin())['security'];

    expect($security)
        ->toMatchArray(['canRevokeOtherSessions' => false, 'canResetByEmail' => false])
        ->and($security['sessionLifetimeMinutes'])->toBe((int) config('session.lifetime'));
});

// ── Your own trail ──────────────────────────────────────────────────────────────────────────

it('keeps account-scoped rows in your trail, which the portfolio feed drops', function () {
    $consultant = $this->consultant();
    passwordChangedAt($consultant, now()->toDateTimeString());

    $trail = PlatformSettingsData::build($consultant)['trail'];

    // The portfolio feed scopes a consultant with whereIn('tenant_id', …), which silently discards
    // every row carrying no tenant — your own password change would never appear anywhere.
    expect($trail)->toHaveCount(1)
        ->and($trail[0]['action'])->toBe('changed_password')
        ->and($trail[0]['tenant'])->toBeNull();
});

it('carries your own IP address, which the portfolio feed withholds', function () {
    $user = $this->superAdmin();
    passwordChangedAt($user, now()->toDateTimeString());

    expect(PlatformSettingsData::build($user)['trail'][0]['ip'])->toBe('203.0.113.9');
});

it('shows only your own rows', function () {
    $mine = $this->superAdmin();
    $theirs = $this->consultant();

    passwordChangedAt($theirs, now()->toDateTimeString());
    passwordChangedAt($mine, now()->toDateTimeString());

    $trail = PlatformSettingsData::build($mine)['trail'];

    expect($trail)->toHaveCount(1);
});

// ── The staff roster ────────────────────────────────────────────────────────────────────────

it('lists super admins, who appear nowhere else in the Console', function () {
    // /consultants filters role = consultant, so before this page the accounts that can reach every
    // client's data were the only ones with no listing at all.
    $super = $this->superAdmin();
    $this->consultant();

    $staff = PlatformSettingsData::build($super)['staff'];

    expect($staff['total'])->toBe(2)
        ->and($staff['superAdmins'])->toBe(1)
        ->and($staff['consultants'])->toBe(1)
        ->and(collect($staff['rows'])->pluck('role')->all())->toContain('super_admin');
});

it('marks which row is you', function () {
    $super = $this->superAdmin();
    $this->consultant();

    $rows = collect(PlatformSettingsData::build($super)['staff']['rows']);

    expect($rows->firstWhere('isYou', true)['id'])->toBe($super->getKey())
        ->and($rows->where('isYou', true))->toHaveCount(1);
});

it('counts the accounts still on the password they were created with', function () {
    $super = $this->superAdmin();
    $consultant = $this->consultant();

    expect(PlatformSettingsData::build($super)['staff']['neverChanged'])->toBe(2);

    passwordChangedAt($consultant, now()->toDateTimeString());

    expect(PlatformSettingsData::build($super)['staff']['neverChanged'])->toBe(1);
});

it('separates a password change from any other recorded action', function () {
    // `lastActionAt` is max(created_at) over everything; `passwordChangedAt` is filtered. Both come
    // out of one grouped aggregate, and a mistake there would silently equate the two.
    $super = $this->superAdmin();
    $tenant = $this->provision('Acme Manufacturing', 'acme');

    PlatformAuditLog::query()->create([
        'platform_user_id' => $super->getKey(),
        'tenant_id' => $tenant->getKey(),
        'action' => PlatformAuditAction::VisitedDashboard,
        'ip_address' => '198.51.100.4',
    ]);

    $row = collect(PlatformSettingsData::build($super)['staff']['rows'])->firstWhere('isYou', true);

    expect($row['lastActionAt'])->not->toBeNull()
        ->and($row['passwordChangedAt'])->toBeNull();
});

it('resolves the whole roster without a query per account', function () {
    $super = $this->superAdmin();

    foreach (range(1, 5) as $i) {
        $this->consultant(['name' => "Consultant {$i}", 'email' => "c{$i}@qms.test"]);
    }

    DB::enableQueryLog();
    PlatformSettingsData::build($super);
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    // Six accounts. A per-account lookup would put this well past a dozen; the grouped aggregate
    // keeps it flat, which is the whole reason the panel is affordable.
    expect($queries)->toBeLessThan(10);
});

// ── Editing your own details ────────────────────────────────────────────────────────────────

it('saves your own name without asking for a password', function () {
    $user = $this->superAdmin();

    $this->actingAsPlatform($user)
        ->put('http://localhost/settings/profile', [
            'name' => 'Renamed Admin',
            'email' => $user->email,
        ])
        ->assertRedirect();

    expect($user->fresh()->name)->toBe('Renamed Admin');
});

it('accepts the empty current_password the form always sends when only the name changed', function () {
    // The React form keeps `current_password` in its payload at all times, so a name-only save
    // arrives as `''` — not as an absent key. `nullable` alone would not save this: an empty string
    // is *present*, so `current_password:platform` would run against it and fail. It passes because
    // Laravel's global ConvertEmptyStringsToNull turns it into null first. Asserted rather than
    // assumed, because removing that middleware would break the page's most common action.
    $user = $this->superAdmin();

    $this->actingAsPlatform($user)
        ->put('http://localhost/settings/profile', [
            'name' => 'Renamed Admin',
            'email' => $user->email,
            'current_password' => '',
        ])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->name)->toBe('Renamed Admin');
});

it('refuses an email change without the current password', function () {
    $user = $this->superAdmin();

    $this->actingAsPlatform($user)
        ->put('http://localhost/settings/profile', [
            'name' => $user->name,
            'email' => 'moved@qms.test',
        ])
        ->assertSessionHasErrors('current_password');

    expect($user->fresh()->email)->toBe('super@qms.test');
});

it('accepts an email change with the current password and records both addresses', function () {
    $user = $this->superAdmin();

    $this->actingAsPlatform($user)
        ->put('http://localhost/settings/profile', [
            'name' => $user->name,
            'email' => 'moved@qms.test',
            'current_password' => 'password',
        ])
        ->assertRedirect();

    expect($user->fresh()->email)->toBe('moved@qms.test');

    $log = PlatformAuditLog::query()->where('action', PlatformAuditAction::UpdatedProfile)->sole();

    // The row is append-only, so it is the only record of what the address used to be — and the
    // single most useful line there is when an account turns out to have been taken over.
    expect($log->properties['from_email'])->toBe('super@qms.test')
        ->and($log->properties['email'])->toBe('moved@qms.test')
        ->and($log->tenant_id)->toBeNull();
});

it('treats a change of casing as no change, because the column is citext', function () {
    $user = $this->superAdmin();

    // Uppercased, and no current password supplied. If the server compared case-sensitively this
    // would demand one — and then fail uniqueness against the account's own row.
    $this->actingAsPlatform($user)
        ->put('http://localhost/settings/profile', [
            'name' => $user->name,
            'email' => 'SUPER@QMS.TEST',
        ])
        ->assertSessionHasNoErrors();
});

it('refuses an email another account already uses', function () {
    $this->consultant(['email' => 'taken@qms.test']);
    $user = $this->superAdmin();

    $this->actingAsPlatform($user)
        ->put('http://localhost/settings/profile', [
            'name' => $user->name,
            'email' => 'taken@qms.test',
            'current_password' => 'password',
        ])
        ->assertSessionHasErrors('email');
});

it('never writes an audit row when nothing actually changed', function () {
    $user = $this->superAdmin();

    $this->actingAsPlatform($user)
        ->put('http://localhost/settings/profile', ['name' => $user->name, 'email' => $user->email])
        ->assertRedirect();

    expect(PlatformAuditLog::query()->count())->toBe(0);
});

// ── Changing your own password ──────────────────────────────────────────────────────────────

it('changes your password and records it', function () {
    $user = $this->superAdmin();

    $this->actingAsPlatform($user)
        ->put('http://localhost/settings/password', [
            'current_password' => 'password',
            'password' => 'a-much-better-secret',
            'password_confirmation' => 'a-much-better-secret',
        ])
        ->assertRedirect();

    // Hashed once, not twice: the model casts `password` to `hashed`, and hashing in the controller
    // as well would lock the account out at the next sign-in without any error to show for it.
    expect(Hash::check('a-much-better-secret', $user->fresh()->password))->toBeTrue();

    $log = PlatformAuditLog::query()->where('action', PlatformAuditAction::ChangedPassword)->sole();

    expect($log->platform_user_id)->toBe($user->getKey())
        ->and($log->tenant_id)->toBeNull();
});

it('refuses a wrong current password', function () {
    $user = $this->superAdmin();

    $this->actingAsPlatform($user)
        ->put('http://localhost/settings/password', [
            'current_password' => 'not-my-password',
            'password' => 'a-much-better-secret',
            'password_confirmation' => 'a-much-better-secret',
        ])
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue()
        ->and(PlatformAuditLog::query()->count())->toBe(0);
});

it('refuses re-submitting the current password as the new one', function () {
    // Otherwise the audit trail records a change that changed nothing — and on a page whose whole
    // purpose is retiring a relayed one-time password, that is the worst possible false positive.
    $user = $this->superAdmin();

    $this->actingAsPlatform($user)
        ->put('http://localhost/settings/password', [
            'current_password' => 'password',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertSessionHasErrors('password');

    expect(PlatformAuditLog::query()->count())->toBe(0);
});

it('refuses an unconfirmed password', function () {
    $user = $this->superAdmin();

    $this->actingAsPlatform($user)
        ->put('http://localhost/settings/password', [
            'current_password' => 'password',
            'password' => 'a-much-better-secret',
            'password_confirmation' => 'a-different-secret',
        ])
        ->assertSessionHasErrors('password');
});

it('checks the current password against the platform guard, not the tenant one', function () {
    // `current_password` defaults to the `web` guard, which on the central domain is the *tenant*
    // guard and is never authenticated — the rule would fail for everybody, and the tempting fix is
    // to drop it. This passes only because the guard is named.
    $user = $this->superAdmin();

    $this->actingAsPlatform($user)
        ->put('http://localhost/settings/password', [
            'current_password' => 'password',
            'password' => 'a-much-better-secret',
            'password_confirmation' => 'a-much-better-secret',
        ])
        ->assertSessionHasNoErrors();
});

it('keeps you signed in after changing your password', function () {
    // The session id is rotated, but the session is not destroyed — being logged out by your own
    // password change reads as a failure and sends people looking for a bug.
    $user = $this->superAdmin();

    $this->actingAsPlatform($user)
        ->put('http://localhost/settings/password', [
            'current_password' => 'password',
            'password' => 'a-much-better-secret',
            'password_confirmation' => 'a-much-better-secret',
        ]);

    $this->get('http://localhost/settings')->assertOk();
});

it('throttles repeated password guesses', function () {
    // The endpoint verifies a credential, so an attacker sitting at an unlocked, already-signed-in
    // machine could otherwise guess their way to *changing* the password and keeping the account.
    $user = $this->superAdmin();

    foreach (range(1, 6) as $ignored) {
        $this->actingAsPlatform($user)->put('http://localhost/settings/password', [
            'current_password' => 'wrong',
            'password' => 'a-much-better-secret',
            'password_confirmation' => 'a-much-better-secret',
        ]);
    }

    $this->actingAsPlatform($user)
        ->put('http://localhost/settings/password', [
            'current_password' => 'wrong',
            'password' => 'a-much-better-secret',
            'password_confirmation' => 'a-much-better-secret',
        ])
        ->assertStatus(429);
});

it('lets a consultant change their own password', function () {
    // The whole point: they are the ones issued a relayed one-time password.
    $consultant = $this->consultant();

    $this->actingAsPlatform($consultant)
        ->put('http://localhost/settings/password', [
            'current_password' => 'password',
            'password' => 'a-much-better-secret',
            'password_confirmation' => 'a-much-better-secret',
        ])
        ->assertRedirect();

    expect(Hash::check('a-much-better-secret', $consultant->fresh()->password))->toBeTrue();
});

it('can only ever edit the signed-in account', function () {
    // Neither route takes an id and neither reads one from the body. This pins that: a consultant
    // posting a super admin's id changes their own row, never someone else's.
    $super = $this->superAdmin();
    $consultant = $this->consultant();

    $this->actingAsPlatform($consultant)
        ->put('http://localhost/settings/profile', [
            'id' => $super->getKey(),
            'platform_user_id' => $super->getKey(),
            'name' => 'Hijacked',
            'email' => $consultant->email,
        ])
        ->assertRedirect();

    expect($super->fresh()->name)->toBe('Super Admin')
        ->and($consultant->fresh()->name)->toBe('Hijacked');
});
