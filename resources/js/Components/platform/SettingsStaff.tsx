import { Link } from '@inertiajs/react';
import { ShieldAlert, Users } from 'lucide-react';

import { formatDate, formatRelative } from '@/lib/dates';
import { initials } from '@/lib/initials';
import type { SettingsStaff as SettingsStaffPayload } from '@/types';

/**
 * Every account that can sign into the Console, grouped by what it reaches.
 *
 * The gap this closes: `/consultants` filters `role = consultant`, so **super admins appear nowhere
 * in the Console**. The accounts that can open any client's workspace, suspend an organization and
 * reset an org admin's password were the only ones with no page at all — exactly backwards for a
 * governance surface, and the reason a stale super-admin account could sit unnoticed indefinitely.
 *
 * The "password" column is the one that earns its width. Console accounts start on a one-time
 * password a super admin generates and reads out, so a row still reading *Never changed* is an
 * account whose credential is known to at least two people.
 *
 * A super admin shows no client count. They reach every client without an assignment, so the honest
 * value is "all", not the `0` rows that `withCount('assignedTenants')` truthfully returns — §5
 * rule 5: zero and not-applicable must not render the same.
 */
export function SettingsStaff({ staff }: { staff: SettingsStaffPayload }) {
    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <Users />
                        </span>
                        Platform staff
                    </div>
                    <div className="subtitle">
                        Every account that can sign into the Console — including the super admins,
                        who are listed nowhere else
                    </div>
                </div>
                <Link href="/consultants" className="type-tag">
                    Manage consultants
                </Link>
            </div>

            <div className="card-body">
                {staff.neverChanged > 0 && (
                    <div className="note warn">
                        <ShieldAlert aria-hidden />
                        <div>
                            <b>
                                {staff.neverChanged} of {staff.total}{' '}
                                {staff.total === 1 ? 'account is' : 'accounts are'} still on the
                                password they were created with.
                            </b>{' '}
                            A consultant&rsquo;s is generated here and relayed by hand; the first
                            super admin&rsquo;s is set in deployment. Either way someone other than
                            the account holder has seen it, so until it is changed the audit trail
                            cannot tell the two of them apart. There is no email reset to send — ask
                            each person to change theirs on their own Account page.
                        </div>
                    </div>
                )}

                <table
                    className="data-table"
                    style={{ marginTop: staff.neverChanged > 0 ? 14 : 0 }}
                >
                    <thead>
                        <tr>
                            <th scope="col">Account</th>
                            <th scope="col">Role</th>
                            <th scope="col" className="col-mid">
                                Clients
                            </th>
                            <th scope="col">Password</th>
                            <th scope="col" className="col-wide">
                                Last action
                            </th>
                            <th scope="col" style={{ textAlign: 'end' }}>
                                Status
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {staff.rows.map((row) => (
                            <tr key={row.id}>
                                <td>
                                    <div className="cell-person">
                                        {/* Rule 18: the presence dot defaults to green, so a
                                            deactivated account needs the modifier or it reads as
                                            "everything is fine". */}
                                        <span
                                            className={`cell-avatar${row.isActive ? '' : ' offline'}`}
                                            aria-hidden
                                        >
                                            {initials(row.name)}
                                        </span>
                                        <div className="min-w-0">
                                            <div className="cell-name" dir="auto">
                                                {row.name}
                                                {row.isYou && (
                                                    <span
                                                        className="type-tag"
                                                        style={{ marginInlineStart: 6 }}
                                                    >
                                                        You
                                                    </span>
                                                )}
                                            </div>
                                            <div className="cell-muted ltr">{row.email}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span
                                        className={`status-pill ${
                                            row.role === 'super_admin' ? 'st-info' : 'st-active'
                                        }`}
                                    >
                                        <span className="dot" aria-hidden />
                                        {row.roleLabel}
                                    </span>
                                </td>
                                <td className="col-mid">
                                    {row.role === 'super_admin' ? (
                                        <span className="cell-muted">All clients</span>
                                    ) : row.assignedCount === 0 ? (
                                        <span className="cell-muted">None assigned</span>
                                    ) : (
                                        <Link href={`/consultants/${row.id}`}>
                                            {row.assignedCount}
                                        </Link>
                                    )}
                                </td>
                                <td>
                                    {row.passwordChangedAt === null ? (
                                        <span className="status-pill st-pending">
                                            <span className="dot" aria-hidden />
                                            Never changed
                                        </span>
                                    ) : (
                                        <span className="mono" style={{ fontSize: 11.5 }}>
                                            {formatDate(row.passwordChangedAt)}
                                        </span>
                                    )}
                                </td>
                                <td className="col-wide">
                                    {row.lastActionAt === null ? (
                                        <span className="cell-muted">Never signed in</span>
                                    ) : (
                                        formatRelative(row.lastActionAt)
                                    )}
                                </td>
                                <td style={{ textAlign: 'end' }}>
                                    <span
                                        className={`status-pill ${row.isActive ? 'st-active' : 'st-inactive'}`}
                                    >
                                        <span className="dot" aria-hidden />
                                        {row.isActive ? 'Active' : 'Deactivated'}
                                    </span>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>

                <div className="kpi-foot">
                    <span className="strong">{staff.total}</span>{' '}
                    {staff.total === 1 ? 'account' : 'accounts'}
                    <span className="sep">·</span>
                    <span className="strong">{staff.superAdmins}</span> with full platform access
                    <span className="sep">·</span>
                    <span className="strong">{staff.consultants}</span>{' '}
                    {staff.consultants === 1 ? 'consultant' : 'consultants'}
                    {staff.inactive > 0 && (
                        <>
                            <span className="sep">·</span>
                            <span className="strong">{staff.inactive}</span> deactivated, who cannot
                            sign in
                        </>
                    )}
                </div>
            </div>
        </div>
    );
}
