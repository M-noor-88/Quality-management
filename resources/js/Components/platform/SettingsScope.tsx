import { Link } from '@inertiajs/react';
import { OrgAvatar } from '@/Components/platform/OrgAvatar';
import { Mail, ShieldCheck, Timer } from 'lucide-react';

import { formatDate } from '@/lib/dates';
import type {
    OrgStatus,
    SettingsAccount,
    SettingsScope as SettingsScopePayload,
    SettingsSecurity,
} from '@/types';

interface SettingsScopeProps {
    account: SettingsAccount;
    scope: SettingsScopePayload;
    security: SettingsSecurity;
}

/**
 * What your role actually reaches, and how sign-in behaves.
 *
 * Nothing else in the Console states this. Every page shows a different portfolio depending on who
 * is signed in, and a consultant had no way to learn whether they were seeing all of QMS's clients
 * or six of them — the rail's one-line scope note was the entire answer. Here the clients are named,
 * because "6 clients" and *which* 6 are different facts when a figure looks wrong.
 *
 * The two limitations at the foot are stated rather than omitted. A reader who is not told there is
 * no email reset will assume there is one, and will discover otherwise at the worst moment.
 */
export function SettingsScope({ account, scope, security }: SettingsScopeProps) {
    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <ShieldCheck />
                        </span>
                        What you can reach
                    </div>
                    <div className="subtitle">Your role in clients, not in permission names</div>
                </div>
            </div>

            <div className="card-body">
                {scope.isSuperAdmin ? (
                    <div className="note info">
                        <ShieldCheck aria-hidden />
                        <div>
                            <b>Super admin.</b> You reach every one of the{' '}
                            <b>{scope.organizations}</b>{' '}
                            {scope.organizations === 1 ? 'organization' : 'organizations'} on the
                            platform without needing an assignment, and you can onboard, suspend and
                            archive them. Archived clients are not counted here, matching every
                            other figure in the Console.
                        </div>
                    </div>
                ) : (
                    <>
                        <div className="note info">
                            <ShieldCheck aria-hidden />
                            <div>
                                <b>Consultant.</b> Every figure in the Console — dashboards,
                                coverage, activity — is limited to the clients you are assigned to.
                                Assignments are made by a super admin from each organization&rsquo;s
                                page.
                            </div>
                        </div>

                        {/* Rule 5: none and "not applicable" are different facts. A consultant with
                            no assignment sees an empty Console, and that is worth saying plainly
                            rather than rendering an empty list. */}
                        {scope.clients !== null && scope.clients.length === 0 ? (
                            <div className="field-hint" style={{ marginTop: 12 }}>
                                You have no clients assigned yet, which is why the Console looks
                                empty. Ask a super admin to assign you.
                            </div>
                        ) : (
                            <div style={{ marginTop: 12 }}>
                                {scope.clients?.map((client) => (
                                    <Link
                                        className="list-link"
                                        href={`/organizations/${client.slug}`}
                                        key={client.id}
                                    >
                                        <OrgAvatar
                                            name={client.name}
                                            status={client.status as OrgStatus}
                                            slug={client.slug}
                                        />
                                        <div className="lr-main">
                                            {/* Rule 16: production names are Arabic inside an LTR
                                                layout and must be isolated. */}
                                            <div className="lr-title" dir="auto">
                                                {client.name}
                                            </div>
                                        </div>
                                        <span
                                            className={`status-pill ${
                                                client.status === 'active'
                                                    ? 'st-active'
                                                    : 'st-pending'
                                            }`}
                                        >
                                            <span className="dot" aria-hidden />
                                            {client.status === 'active' ? 'Active' : 'Suspended'}
                                        </span>
                                    </Link>
                                ))}
                            </div>
                        )}
                    </>
                )}

                <div className="divider" />

                <div className="list-row">
                    <div className="sq-ic" aria-hidden>
                        <Timer />
                    </div>
                    <div className="lr-main">
                        <div className="lr-title">
                            Sessions expire after {security.sessionLifetimeMinutes} minutes
                        </div>
                        <div className="lr-sub">
                            Counted from your last request, not from sign-in. &ldquo;Keep me signed
                            in&rdquo; at login extends it across browser restarts.
                        </div>
                    </div>
                </div>

                {!security.canResetByEmail && (
                    <div className="list-row">
                        <div className="sq-ic warn" aria-hidden>
                            <Mail />
                        </div>
                        <div className="lr-main">
                            <div className="lr-title">
                                There is no &ldquo;forgot password&rdquo; here
                            </div>
                            <div className="lr-sub">
                                The Console sends no mail, so a locked-out account can only be
                                restored by a super admin. Your clients&rsquo; own users do have a
                                reset link — staff accounts do not.
                            </div>
                        </div>
                    </div>
                )}

                <div className="kpi-foot">
                    Account opened <span className="strong">{formatDate(account.createdAt)}</span>
                    <span className="sep">·</span>
                    <span>{account.isActive ? 'Active' : 'Deactivated'}</span>
                </div>
            </div>
        </div>
    );
}
