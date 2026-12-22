import { Link } from '@inertiajs/react';
import { History } from 'lucide-react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { formatDateTime } from '@/lib/dates';
import { ACTION_LABEL } from '@/lib/platform';
import type { SettingsTrailItem } from '@/types';

/**
 * Your own last actions in the Console — the honest answer to "has anyone else been using my
 * account", which is what people open a "sessions and devices" panel to find out.
 *
 * There is no sessions panel here and there cannot be an honest one: Console sessions live in Redis
 * keyed by session id, with nothing tying them back to a user, so a list of "your devices" would be
 * invented. This is the real evidence instead — every action is already recorded, append-only, with
 * the address it came from.
 *
 * The IP column is the point of the panel, and it is shown here and nowhere else on purpose:
 * `PlatformAnalyticsData::recentActivity()` withholds `ip_address` from the portfolio feed, because
 * showing one staff member another's address is surveillance. Showing you your own is the signal —
 * an address you do not recognise beside an action you do not remember is the thing to escalate.
 *
 * A row with no client is an account-scoped action (a password change), not missing data, and the
 * client cell says so rather than rendering a bare dash.
 */
export function SettingsTrail({ trail }: { trail: SettingsTrailItem[] }) {
    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <History />
                        </span>
                        Your recent activity
                    </div>
                    <div className="subtitle">
                        Everything the Console recorded under your name, most recent first
                    </div>
                </div>
                <Link href="/audit-log" className="type-tag">
                    Whole portfolio
                </Link>
            </div>

            <div className="card-body">
                {trail.length === 0 ? (
                    <EmptyPanel
                        icon={History}
                        title="Nothing recorded yet"
                        description="The Console records account changes and every time a client's workspace is opened. Your first entry appears as soon as you do one of those."
                        inset
                    />
                ) : (
                    <>
                        <table className="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">When</th>
                                    <th scope="col">Action</th>
                                    <th scope="col" className="col-mid">
                                        Client
                                    </th>
                                    <th scope="col" className="col-wide">
                                        From
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {trail.map((entry) => (
                                    <tr key={entry.id}>
                                        <td className="mono" style={{ fontSize: 11.5 }}>
                                            {formatDateTime(entry.createdAt)}
                                        </td>
                                        <td>{ACTION_LABEL[entry.action] ?? entry.action}</td>
                                        <td className="col-mid">
                                            {entry.tenant === null ? (
                                                <span className="cell-muted">Your account</span>
                                            ) : entry.tenantSlug === null ? (
                                                <span dir="auto">{entry.tenant}</span>
                                            ) : (
                                                <Link
                                                    href={`/organizations/${entry.tenantSlug}`}
                                                    dir="auto"
                                                >
                                                    {entry.tenant}
                                                </Link>
                                            )}
                                        </td>
                                        <td className="col-wide mono" style={{ fontSize: 11.5 }}>
                                            {/* Rule 5: an unrecorded address is not "unknown from
                                                nowhere" — older rows predate IP capture on some
                                                actions, and a fabricated dash would read as one. */}
                                            {entry.ip ?? (
                                                <span className="cell-muted">Not recorded</span>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>

                        <div className="kpi-foot">
                            <span className="strong">{trail.length}</span> most recent{' '}
                            {trail.length === 1 ? 'entry' : 'entries'}. The trail is append-only —
                            nobody, including a super admin, can edit or remove a row. An address
                            you do not recognise beside an action you do not remember is worth
                            raising.
                        </div>
                    </>
                )}
            </div>
        </div>
    );
}
