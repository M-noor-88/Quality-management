import { Link } from '@inertiajs/react';
import { UserPlus, Users } from 'lucide-react';
import { useMemo, useState } from 'react';

import { SortableHeader, type Sort } from '@/Components/data/SortableHeader';
import { TableShell } from '@/Components/data/TableShell';
import { formatDateTime, formatRelative } from '@/lib/dates';
import { initials } from '@/lib/initials';
import type { CoverageRosterRow } from '@/types';

type SortKey = 'name' | 'clients' | 'open' | 'overdue' | 'untouched';

/**
 * What each consultant is actually carrying.
 *
 * The column that earns this table is **Longest untouched**. Client count says how many names are
 * on someone's list, and that is the number that misleads: three onboarding clients cost more than
 * six settled ones, and a consultant with four clients they last opened in June is not "covered" in
 * any sense the firm would defend to a client.
 *
 * A consultant carrying nobody reads as **Available** rather than a row of zeros — idle capacity is
 * information, not a fault, and it answers "who takes the next engagement".
 *
 * The whole roster is shown rather than paginated: a consulting firm's roster is tens of people,
 * and paging it would hide the person you opened the page to find.
 */
export function CoverageRoster({ roster }: { roster: CoverageRosterRow[] }) {
    const [sort, setSort] = useState<Sort<SortKey>>({ key: 'clients', dir: 'desc' });

    const sorted = useMemo(() => {
        const direction = sort.dir === 'asc' ? 1 : -1;

        return [...roster].sort((a, b) => {
            switch (sort.key) {
                case 'clients':
                    // Ties on headcount break on the work inside the book, which is the thing
                    // the count was standing in for.
                    return (a.clients - b.clients || a.openFindings - b.openFindings) * direction;
                case 'open':
                    return (a.openFindings - b.openFindings) * direction;
                case 'overdue':
                    return (a.overdueFindings - b.overdueFindings) * direction;
                case 'untouched':
                    // A consultant with no clients has no untouched client. `-1` keeps them below
                    // a genuine 0 days: "nobody to neglect" is not "opened everything today".
                    return ((a.oldestSilentDays ?? -1) - (b.oldestSilentDays ?? -1)) * direction;
                default:
                    return a.name.localeCompare(b.name) * direction;
            }
        });
    }, [roster, sort]);

    const toggleSort = (key: SortKey) => {
        setSort((current) =>
            current.key === key
                ? { key, dir: current.dir === 'asc' ? 'desc' : 'asc' }
                : // A new column opens on the reading people want: A–Z for a name, worst-first for
                  // a number.
                  { key, dir: key === 'name' ? 'asc' : 'desc' },
        );
    };

    if (roster.length === 0) {
        return (
            <div className="card">
                <div className="card-header">
                    <div className="card-title-block">
                        <div className="title">
                            <span className="title-ic" aria-hidden>
                                <Users />
                            </span>
                            Roster load
                        </div>
                    </div>
                </div>
                <div className="card-body">
                    <div className="empty-inline">
                        <UserPlus aria-hidden />
                        <div>
                            <div className="ei-title">No active consultants</div>
                            <div className="ei-sub">
                                <Link href="/consultants">Add one</Link> to start assigning clients.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        );
    }

    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <Users />
                        </span>
                        Roster load
                    </div>
                    <div className="subtitle">
                        What each consultant carries, and their longest-untouched client.
                    </div>
                </div>
                <Link href="/consultants" className="type-tag">
                    Manage roster
                </Link>
            </div>

            <div className="card-body" style={{ paddingTop: 0 }}>
                <TableShell count={sorted.length} noun="consultant">
                    <table className="data-table">
                        <thead>
                            <tr>
                                <SortableHeader
                                    label="Consultant"
                                    sortKey="name"
                                    sort={sort}
                                    onSort={toggleSort}
                                />
                                <SortableHeader
                                    label="Clients"
                                    sortKey="clients"
                                    sort={sort}
                                    onSort={toggleSort}
                                />
                                <SortableHeader
                                    label="Open"
                                    sortKey="open"
                                    sort={sort}
                                    onSort={toggleSort}
                                />
                                <SortableHeader
                                    label="Overdue"
                                    sortKey="overdue"
                                    sort={sort}
                                    onSort={toggleSort}
                                />
                                <SortableHeader
                                    label="Longest untouched"
                                    sortKey="untouched"
                                    sort={sort}
                                    onSort={toggleSort}
                                />
                                <th className="col-wide">Last opened</th>
                            </tr>
                        </thead>
                        <tbody>
                            {sorted.map((row) => (
                                <tr key={row.id}>
                                    <td>
                                        <Link
                                            className="cell-person"
                                            href={`/consultants/${row.id}`}
                                        >
                                            <span className="cell-avatar" aria-hidden>
                                                {initials(row.name)}
                                            </span>
                                            <div className="min-w-0">
                                                <span className="cell-name" dir="auto">
                                                    {row.name}
                                                </span>
                                                {/* The mix describes the person, not a separate
                                                    measure — as a sub-line it reads the same and
                                                    gives the table back a whole column. Omitted
                                                    when idle: the Available pill beside it already
                                                    says there is nothing to break down. */}
                                                {row.clients > 0 && (
                                                    <div className="cell-role">
                                                        {row.onboarding} onboarding · {row.live}{' '}
                                                        live
                                                    </div>
                                                )}
                                            </div>
                                        </Link>
                                    </td>
                                    <td>
                                        {row.clients === 0 ? (
                                            <span className="status-pill st-inactive">
                                                <span className="dot" aria-hidden />
                                                Available
                                            </span>
                                        ) : (
                                            <span className="cell-count">{row.clients}</span>
                                        )}
                                    </td>
                                    <td>
                                        {row.openFindings === 0 ? (
                                            <span className="cell-muted">—</span>
                                        ) : (
                                            <span className="cell-count">{row.openFindings}</span>
                                        )}
                                    </td>
                                    <td>
                                        {row.overdueFindings === 0 ? (
                                            <span className="cell-muted">—</span>
                                        ) : (
                                            <span className="inline-flag">
                                                {row.overdueFindings}
                                            </span>
                                        )}
                                    </td>
                                    <td>
                                        {row.oldestSilentDays === null ? (
                                            <span className="cell-muted">—</span>
                                        ) : row.silentClients > 0 ? (
                                            <span
                                                className="status-pill st-pending"
                                                title={`${row.silentClients} of ${row.clients} past the window`}
                                            >
                                                <span className="dot" aria-hidden />
                                                {row.oldestSilentDays}d
                                            </span>
                                        ) : (
                                            <span className="cell-muted">
                                                {row.oldestSilentDays}d
                                            </span>
                                        )}
                                    </td>
                                    <td className="col-wide cell-muted">
                                        {row.lastContactAt === null ? (
                                            'never'
                                        ) : (
                                            <span title={formatDateTime(row.lastContactAt)}>
                                                {formatRelative(row.lastContactAt)}
                                            </span>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </TableShell>
            </div>
        </div>
    );
}
