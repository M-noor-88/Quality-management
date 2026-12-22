import { Head } from '@inertiajs/react';

import { SettingsIdentity } from '@/Components/platform/SettingsIdentity';
import { SettingsPassword } from '@/Components/platform/SettingsPassword';
import { SettingsScope } from '@/Components/platform/SettingsScope';
import { SettingsStaff } from '@/Components/platform/SettingsStaff';
import { SettingsTrail } from '@/Components/platform/SettingsTrail';
import { PlatformLayout } from '@/Layouts/PlatformLayout';
import type { PlatformSettings } from '@/types';

interface SettingsIndexProps {
    settings: PlatformSettings;
}

/**
 * Account (`/settings`) — your own Console account, and who else can reach the platform.
 *
 * ## Why this page and not a preferences screen
 *
 * The obvious reading of a "Settings" entry is a screen of platform toggles. There are none to
 * build honestly: nothing in the schema stores a platform preference, so every switch would either
 * need a new table or would do nothing, and a control that does nothing is worse than an absent one.
 *
 * What the Console genuinely lacked was smaller and much sharper. `CreateConsultantAction` issues a
 * consultant a one-time `Str::password(16)` for the super admin to relay by hand, because Phase 1
 * sends no mail — and **nothing could ever change it**. No self-service form, and no
 * `/forgot-password` on the central domain, though tenant users have had one all along. So every
 * consultant was permanently signed in on a credential their manager generated and read, while the
 * audit trail attributed client-data access to them by name. That is what this page is for.
 *
 * ## Archetype
 *
 * **Governance** (DESIGN.md §6.5) — scope, then data, then traceability, in that order:
 *
 * 1. **What you can reach** and **your details** — scope before anything else, because it is the
 *    fact that changes how every other page in the Console should be read.
 * 2. **Password** — the action the page exists to offer.
 * 3. **Your recent activity** — traceability, and the only honest answer available to "has someone
 *    else used my account". A sessions-and-devices list would have to be invented: sessions live in
 *    Redis keyed by session id, with nothing linking them back to a user.
 * 4. **Platform staff** — super admin only, and withheld in the payload rather than at the route,
 *    so a consultant is never served data the page then hides.
 *
 * Not super-admin only. The rail had this entry flagged `superAdminOnly`, which would have hidden
 * the password form from the only people who cannot currently change their password.
 *
 * Central tables only — no tenant schema is entered, so the page costs the same at 20 clients and
 * at 500, and the staff roster resolves in one grouped aggregate rather than a query per account.
 */
export default function SettingsIndex({ settings }: SettingsIndexProps) {
    const { account, scope, security, trail, staff } = settings;

    return (
        <PlatformLayout breadcrumbs={[{ label: 'Governance' }, { label: 'Account' }]}>
            <Head title="Account" />

            <div className="page-title-row fade-up">
                <div>
                    <div className="page-title">Account</div>
                    <div className="page-subtitle">
                        Your Console sign-in, what it reaches, and what has been done with it
                        {scope.isSuperAdmin && staff !== null && (
                            <>
                                {' '}
                                — plus the {staff.total}{' '}
                                {staff.total === 1 ? 'account' : 'accounts'} that can sign in
                            </>
                        )}
                        .
                    </div>
                </div>
            </div>

            {/* Details and password on the wide side; scope and the sign-in rules beside them,
                because the limitations only make sense while you are reading the forms. */}
            <div className="split-main">
                <div className="stack">
                    <SettingsIdentity account={account} />
                    <SettingsPassword security={security} />
                </div>
                <div className="stack">
                    <SettingsScope account={account} scope={scope} security={security} />
                </div>
            </div>

            <SettingsTrail trail={trail} />

            {staff !== null && <SettingsStaff staff={staff} />}
        </PlatformLayout>
    );
}
