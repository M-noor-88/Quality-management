<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Actions\RecordPlatformAudit;
use App\Modules\Tenancy\Enums\PlatformAuditAction;
use App\Modules\Tenancy\Http\Requests\UpdatePlatformPasswordRequest;
use App\Modules\Tenancy\Http\Requests\UpdatePlatformProfileRequest;
use App\Modules\Tenancy\Models\PlatformUser;
use App\Modules\Tenancy\Support\PlatformSettingsData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Account (`/settings`) — the signed-in staff member's own Console account.
 *
 * **Not super-admin only, deliberately.** The rail had this entry flagged `superAdminOnly`, which
 * would have hidden the password form from consultants — the only people who cannot currently
 * change their password, because `CreateConsultantAction` issues them one and nothing lets them
 * replace it. The one super-admin-restricted part is the staff roster, and that is withheld in the
 * payload (`PlatformSettingsData::build()` sends `staff => null`), not by guarding the route.
 *
 * Every write here acts on `Auth::guard('platform')->user()` and takes no id from the request, so
 * there is no object to authorize and nothing to confuse: a staff member can only ever edit
 * themselves. Both writes are audited, and the audit rows carry no `tenant_id` — see
 * `PlatformAuditAction::tenantless()`.
 */
final class PlatformSettingsController
{
    public function __construct(private readonly RecordPlatformAudit $audit) {}

    public function index(): InertiaResponse
    {
        return Inertia::render('Platform/Settings/Index', [
            'settings' => PlatformSettingsData::build($this->user()),
        ]);
    }

    /**
     * Save your own name and email.
     *
     * The audit row records **which fields changed and what the email became** — never the old
     * password or the new one. An email change is the single most useful line in an account
     * takeover investigation, because it is how an attacker keeps the account.
     */
    public function updateProfile(UpdatePlatformProfileRequest $request): RedirectResponse
    {
        $user = $this->user();

        $name = $request->string('name')->trim()->value();
        $email = $request->string('email')->trim()->value();

        $changed = array_keys(array_filter([
            'name' => $name !== $user->name,
            'email' => $request->emailIsChanging($user),
        ]));

        if ($changed === []) {
            return back();
        }

        $properties = ['changed' => $changed];

        if (in_array('email', $changed, true)) {
            // Both sides of the move: the row is append-only, so this is the only record of what
            // the address used to be.
            $properties['from_email'] = $user->email;
            $properties['email'] = $email;
        }

        $user->forceFill(['name' => $name, 'email' => $email])->save();

        $this->audit->execute(
            PlatformAuditAction::UpdatedProfile,
            $user->getKey(),
            null,
            $properties,
            $request->ip(),
        );

        return back()->with('success', 'Your account details were updated.');
    }

    /**
     * Change your own password.
     *
     * The session id is rotated on success so that a session id captured before the change cannot
     * be replayed after it. That is **not** the same as signing out other devices: sessions are in
     * Redis and `AuthenticateSession` is not registered, so a session opened elsewhere survives.
     * The page says so rather than implying otherwise — see `PlatformSettingsData::security()`.
     */
    public function updatePassword(UpdatePlatformPasswordRequest $request): RedirectResponse
    {
        $user = $this->user();

        // The model casts `password` to `hashed`, so the plain value is hashed on save — hashing
        // it here as well would double-hash it and lock the account out on the next sign-in.
        $user->forceFill(['password' => $request->string('password')->value()])->save();

        $request->session()->regenerate();

        $this->audit->execute(
            PlatformAuditAction::ChangedPassword,
            $user->getKey(),
            null,
            [],
            $request->ip(),
        );

        return back()->with('success', 'Your password was changed. You are still signed in here.');
    }

    private function user(): PlatformUser
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('platform')->user();

        return $user;
    }
}
