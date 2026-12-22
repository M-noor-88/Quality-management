import { Link } from '@inertiajs/react';
import { CircleAlert, Users } from 'lucide-react';

import { OrgAvatar } from '@/Components/platform/OrgAvatar';
import { ORG_STATUS, OrgStatusBadge } from '@/Components/platform/OrgStatusBadge';
import { formatRelative } from '@/lib/dates';
import type { Organization } from '@/types';

/**
 * One client organization as a card.
 *
 * The card view exists because the table answers "compare these clients on one column" and this
 * answers "show me the portfolio" — the same rows, a different question. It is not a prettier
 * table: it carries the mark, the systems in use, the two numbers that decide whether the client
 * needs attention, and who covers it, which is the set a person actually scans for.
 *
 * **Every number here is guarded on `measured`.** A client the rollup has never reached returns
 * `0` for open findings and `0` for overdue, and a card that renders those as figures says
 * "nothing wrong here" about a client nobody has looked at yet (§5 rule 5). Unmeasured cards say
 * so and show no counts at all.
 *
 * The whole card is one link. A card with several competing links is a card people stop clicking,
 * and the profile is where every one of those links would have gone anyway.
 */
export function OrgCard({ org }: { org: Organization }) {
    return (
        <Link
            className={`org-tile${org.status !== 'active' ? ' is-dim' : ''}`}
            href={`/organizations/${org.slug}`}
        >
            <div className="ot-head">
                <OrgAvatar name={org.name} status={org.status} slug={org.slug} size="md" />
                <div className="ot-id">
                    {/* Rule 16: production names are Arabic inside an LTR layout. */}
                    <div className="ot-name" dir="auto">
                        {org.name}
                    </div>
                    <div className="ot-slug mono">{org.slug}</div>
                </div>
                <OrgStatusBadge status={org.status} />
            </div>

            <div className="ot-systems">
                {org.standardsInUse.length === 0 ? (
                    <span className="ot-none">
                        {org.primaryStandard ?? 'No management system chosen'}
                    </span>
                ) : (
                    <>
                        {org.standardsInUse.slice(0, 3).map((standard) => (
                            <span className="tag" key={standard}>
                                {standard}
                            </span>
                        ))}
                        {org.standardsInUse.length > 3 && (
                            <span className="tag more">+{org.standardsInUse.length - 3}</span>
                        )}
                    </>
                )}
            </div>

            <div className="ot-stats">
                <div>
                    <span className="ots-value">{org.usersCount}</span>
                    <span className="ots-label">{org.usersCount === 1 ? 'User' : 'Users'}</span>
                </div>
                <div>
                    <span
                        className={`ots-value${org.measured && org.findingsOpen > 0 ? ' is-warn' : ''}`}
                    >
                        {org.measured ? org.findingsOpen : '—'}
                    </span>
                    <span className="ots-label">Open</span>
                </div>
                <div>
                    <span
                        className={`ots-value${org.measured && org.findingsOverdue > 0 ? ' is-danger' : ''}`}
                    >
                        {org.measured ? org.findingsOverdue : '—'}
                    </span>
                    <span className="ots-label">Overdue</span>
                </div>
                <div>
                    {/* Rule 5: a client with nothing to close shows an em dash, not 0%. "Closed
                        nothing" and "had nothing to close" are different facts. */}
                    <span className="ots-value">
                        {org.closureRate === null ? '—' : `${Math.round(org.closureRate)}%`}
                    </span>
                    <span className="ots-label">Closure</span>
                </div>
            </div>

            <div className="ot-foot">
                {!org.measured ? (
                    <span className="ot-flag">
                        <CircleAlert aria-hidden />
                        Not measured yet — the rollup has not reached this client
                    </span>
                ) : !org.setupCompleted ? (
                    <span className="ot-flag is-warn">
                        <CircleAlert aria-hidden />
                        Still building its quality system
                    </span>
                ) : (
                    <span className="ot-consultants">
                        <Users aria-hidden />
                        {org.consultants.length === 0 ? (
                            <span className="is-muted">No consultant assigned</span>
                        ) : (
                            org.consultants.map((c) => c.name).join(', ')
                        )}
                    </span>
                )}

                {/* "Last seen", not "Active": an archived or suspended client still has a final
                    activity timestamp, and labelling it "Active 3mo ago" contradicts the status
                    pill two lines above it. */}
                <span className="ot-when">
                    {org.lastActivityAt === null
                        ? ORG_STATUS[org.status].label
                        : `Last seen ${formatRelative(org.lastActivityAt)}`}
                </span>
            </div>
        </Link>
    );
}
