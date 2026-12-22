import { Head, Link, usePage } from '@inertiajs/react';
import {
    Building2,
    CircleCheck,
    ClipboardList,
    Download,
    LayoutGrid,
    List,
    Plus,
    SearchX,
    TriangleAlert,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { FilterChipGroup, FilterPanel } from '@/Components/data/FilterPanel';
import { FilterToolbar } from '@/Components/data/FilterToolbar';
import { KpiCard } from '@/Components/data/KpiCard';
import { SortableHeader, type Sort } from '@/Components/data/SortableHeader';
import { TableShell } from '@/Components/data/TableShell';
import { OrgAvatar } from '@/Components/platform/OrgAvatar';
import { OrgCard } from '@/Components/platform/OrgCard';
import { ORG_STATUS, OrgStatusBadge } from '@/Components/platform/OrgStatusBadge';
import { PlatformLayout } from '@/Layouts/PlatformLayout';
import { downloadCsv } from '@/lib/csv';
import { formatDate, formatRelative, today } from '@/lib/dates';
import type { Organization, OrgStatus, SharedProps } from '@/types';

interface IndexProps {
    organizations: Organization[];
}

type StatusFilter = 'all' | OrgStatus;
type SetupFilter = 'all' | 'complete' | 'in_setup';
type AttentionFilter = 'all' | 'overdue' | 'unassigned';
type SortKey = 'name' | 'users' | 'onboarded' | 'open' | 'overdue' | 'activity';
type ViewMode = 'table' | 'cards';

/** Remembered per browser so the choice survives a navigation away and back. */
const VIEW_KEY = 'qms.orgs.view';

function storedView(): ViewMode {
    if (typeof window === 'undefined') {
        return 'table';
    }

    try {
        return window.localStorage.getItem(VIEW_KEY) === 'cards' ? 'cards' : 'table';
    } catch {
        // Private-mode browsers throw on access rather than returning null.
        return 'table';
    }
}

/**
 * Client organizations — archetype B (index).
 *
 * ## What changed and why
 *
 * The index used to show a headcount and a date, which cannot answer the question people open it
 * with: *which of these clients needs me*. Every figure needed to answer it was already on the
 * rollup row the controller loads — open findings, overdue, closure rate, last activity, the
 * assigned consultant — so the page now carries them at **no extra query** (§5 rule 27).
 *
 * ## Two views, one dataset
 *
 * The table compares clients down a column; the cards show the portfolio. Neither is a decoration
 * of the other — they answer different questions, and the search, filters and sort apply to both,
 * so switching never changes *which* rows you are looking at. The choice is remembered per browser.
 *
 * ## The honesty rule this page turns on
 *
 * A client the rollup has never reached returns `0` open and `0` overdue. Rendering those as
 * figures tells the reader "nothing wrong here" about a client nobody has measured — so every
 * count is guarded on `measured` and an unmeasured client shows `—` and says why (§5 rule 5).
 *
 * Search, sort and filtering all run **client-side over the rows already loaded**, which is honest
 * about what the backend does today: every Console index returns its whole scope in one payload.
 * Server-side pagination touches controllers, shapers and tests and belongs in its own piece of
 * work (§7).
 */
export default function Index({ organizations }: IndexProps) {
    const { props } = usePage<SharedProps>();
    const canCreate = props.auth.platformUser?.role === 'super_admin';

    const [query, setQuery] = useState('');
    const [filtersOpen, setFiltersOpen] = useState(false);
    const [status, setStatus] = useState<StatusFilter>('all');
    const [setup, setSetup] = useState<SetupFilter>('all');
    const [attention, setAttention] = useState<AttentionFilter>('all');
    const [sort, setSort] = useState<Sort<SortKey>>({ key: 'name', dir: 'asc' });
    const [view, setView] = useState<ViewMode>(storedView);

    useEffect(() => {
        try {
            window.localStorage.setItem(VIEW_KEY, view);
        } catch {
            // A browser that refuses storage still gets a working toggle for this visit.
        }
    }, [view]);

    // Portfolio totals — always the whole scope, never the filtered view, so the band stays a
    // fixed frame of reference while the reader narrows the list underneath it.
    const totals = useMemo(
        () => ({
            active: organizations.filter((org) => org.status === 'active').length,
            inSetup: organizations.filter((org) => org.status !== 'archived' && !org.setupCompleted)
                .length,
            overdue: organizations.reduce(
                (sum, org) => sum + (org.measured ? org.findingsOverdue : 0),
                0,
            ),
            overdueClients: organizations.filter((org) => org.measured && org.findingsOverdue > 0)
                .length,
            users: organizations.reduce((sum, org) => sum + org.usersCount, 0),
            unmeasured: organizations.filter((org) => !org.measured).length,
        }),
        [organizations],
    );

    const rows = useMemo(() => {
        const term = query.trim().toLowerCase();

        const matched = organizations.filter((org) => {
            if (status !== 'all' && org.status !== status) {
                return false;
            }
            if (setup !== 'all' && org.setupCompleted !== (setup === 'complete')) {
                return false;
            }
            if (attention === 'overdue' && !(org.measured && org.findingsOverdue > 0)) {
                return false;
            }
            if (attention === 'unassigned' && org.consultants.length > 0) {
                return false;
            }
            if (term === '') {
                return true;
            }

            return (
                org.name.toLowerCase().includes(term) ||
                org.slug.toLowerCase().includes(term) ||
                org.standardsInUse.some((standard) => standard.toLowerCase().includes(term)) ||
                org.consultants.some((c) => c.name.toLowerCase().includes(term))
            );
        });

        const direction = sort.dir === 'asc' ? 1 : -1;

        return [...matched].sort((a, b) => {
            if (sort.key === 'users') {
                return (a.usersCount - b.usersCount) * direction;
            }
            if (sort.key === 'open') {
                return (a.findingsOpen - b.findingsOpen) * direction;
            }
            if (sort.key === 'overdue') {
                return (a.findingsOverdue - b.findingsOverdue) * direction;
            }
            if (sort.key === 'activity') {
                return (a.lastActivityAt ?? '').localeCompare(b.lastActivityAt ?? '') * direction;
            }
            if (sort.key === 'onboarded') {
                return (a.createdAt ?? '').localeCompare(b.createdAt ?? '') * direction;
            }

            return a.name.localeCompare(b.name) * direction;
        });
    }, [organizations, query, status, setup, attention, sort]);

    const activeFilterCount =
        (status === 'all' ? 0 : 1) + (setup === 'all' ? 0 : 1) + (attention === 'all' ? 0 : 1);

    function toggleSort(key: SortKey) {
        setSort((previous) =>
            previous.key === key
                ? { key, dir: previous.dir === 'asc' ? 'desc' : 'asc' }
                : { key, dir: key === 'name' ? 'asc' : 'desc' },
        );
    }

    function clearFilters() {
        setStatus('all');
        setSetup('all');
        setAttention('all');
        setQuery('');
    }

    /** Exports exactly what the list is showing — the filtered, sorted rows, nothing more. */
    function exportCsv() {
        downloadCsv(
            `organizations-${today()}.csv`,
            [
                'Organization',
                'Subdomain',
                'Status',
                'Management systems',
                'Users',
                'Open findings',
                'Overdue',
                'Closure rate',
                'Consultants',
                'Setup',
                'Last activity',
                'Onboarded',
            ],
            rows.map((org) => [
                org.name,
                org.slug,
                ORG_STATUS[org.status].label,
                org.standardsInUse.join('; '),
                String(org.usersCount),
                // "Not measured" rather than 0, so a spreadsheet cannot average an unmeasured
                // client into a portfolio figure as though it were a clean one.
                org.measured ? String(org.findingsOpen) : 'Not measured',
                org.measured ? String(org.findingsOverdue) : 'Not measured',
                org.closureRate === null ? '—' : `${Math.round(org.closureRate)}%`,
                org.consultants.map((c) => c.name).join('; '),
                org.setupCompleted ? 'Complete' : 'In setup',
                org.lastActivityAt === null ? 'Never' : formatDate(org.lastActivityAt),
                formatDate(org.createdAt),
            ]),
        );
    }

    return (
        <PlatformLayout
            breadcrumbs={[{ label: 'Organizations' }]}
            search={{ placeholder: 'Search organizations…', value: query, onChange: setQuery }}
        >
            <Head title="Organizations" />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Organizations</div>
                    <div className="page-subtitle">
                        Every client onboarded onto the platform, the management systems it runs,
                        the state of its workspace, and what it currently needs.
                    </div>
                </div>
                <div className="page-actions">
                    <ViewToggle view={view} onChange={setView} />
                    <button
                        type="button"
                        className="toolbar-btn"
                        onClick={exportCsv}
                        disabled={rows.length === 0}
                    >
                        <Download aria-hidden /> Export
                    </button>
                    {canCreate && (
                        <Link className="btn-add" href="/organizations/create">
                            <Plus aria-hidden /> Onboard organization
                        </Link>
                    )}
                </div>
            </div>

            <div className="kpi-grid">
                <KpiCard
                    label="TOTAL"
                    value={organizations.length}
                    sub={
                        totals.unmeasured > 0
                            ? `${totals.unmeasured} not yet measured by the rollup`
                            : 'Organizations in your portfolio'
                    }
                    icon={Building2}
                    tone="primary"
                />
                <KpiCard
                    label="ACTIVE"
                    value={totals.active}
                    sub="Workspaces running now"
                    icon={CircleCheck}
                    tone="success"
                    modifier="highlight"
                />
                <KpiCard
                    label="IN SETUP"
                    value={totals.inSetup}
                    sub="Still building their quality system"
                    icon={ClipboardList}
                    tone="warn"
                    modifier={totals.inSetup > 0 ? 'urgent' : undefined}
                />
                {/* Rule 6: a figure needs a denominator or a comparison. "12 overdue" is
                    decoration; "12 overdue across 3 of 24 clients" is a sentence to act on. */}
                <KpiCard
                    label="OVERDUE"
                    value={totals.overdue}
                    sub={
                        totals.overdue === 0
                            ? 'Nothing past its due date'
                            : `Across ${totals.overdueClients} of ${organizations.length} clients`
                    }
                    icon={TriangleAlert}
                    // KpiCard has no `danger` tone and this is not the place to add one — `urgent`
                    // is the modifier the design system already uses for work that is late.
                    tone="warn"
                    modifier={totals.overdue > 0 ? 'urgent' : undefined}
                />
            </div>

            <FilterToolbar
                search={{
                    value: query,
                    onChange: setQuery,
                    placeholder: 'Search by name, subdomain, system or consultant…',
                }}
                filtersOpen={filtersOpen}
                onToggleFilters={() => setFiltersOpen((open) => !open)}
                activeFilterCount={activeFilterCount}
            />

            <FilterPanel
                open={filtersOpen}
                onClear={clearFilters}
                clearDisabled={activeFilterCount === 0 && query === ''}
            >
                <FilterChipGroup<StatusFilter>
                    title="ACCOUNT STATUS"
                    value={status}
                    onChange={setStatus}
                    options={[
                        { value: 'all', label: 'All' },
                        {
                            value: 'active',
                            label: ORG_STATUS.active.label,
                            color: ORG_STATUS.active.dot,
                        },
                        {
                            value: 'suspended',
                            label: ORG_STATUS.suspended.label,
                            color: ORG_STATUS.suspended.dot,
                        },
                        {
                            value: 'archived',
                            label: ORG_STATUS.archived.label,
                            color: ORG_STATUS.archived.dot,
                        },
                    ]}
                />
                <FilterChipGroup<SetupFilter>
                    title="SETUP"
                    value={setup}
                    onChange={setSetup}
                    options={[
                        { value: 'all', label: 'All' },
                        { value: 'complete', label: 'Complete', color: 'var(--ok)' },
                        { value: 'in_setup', label: 'In setup', color: 'var(--warn)' },
                    ]}
                />
                <FilterChipGroup<AttentionFilter>
                    title="NEEDS ATTENTION"
                    value={attention}
                    onChange={setAttention}
                    options={[
                        { value: 'all', label: 'All' },
                        { value: 'overdue', label: 'Has overdue findings', color: 'var(--danger)' },
                        { value: 'unassigned', label: 'No consultant', color: 'var(--warn)' },
                    ]}
                />
            </FilterPanel>

            {organizations.length === 0 ? (
                <EmptyPanel
                    icon={Building2}
                    title="No organizations yet"
                    description="Onboard your first client to provision its workspace and start building its quality system."
                    action={
                        canCreate && (
                            <Link className="btn-add" href="/organizations/create">
                                <Plus aria-hidden /> Onboard organization
                            </Link>
                        )
                    }
                />
            ) : rows.length === 0 ? (
                <EmptyPanel
                    icon={SearchX}
                    title="No organization matches this filter"
                    description="Widen the account status, setup or attention filter, or clear the search term."
                    action={
                        <button type="button" className="btn-add" onClick={clearFilters}>
                            Clear filters
                        </button>
                    }
                />
            ) : view === 'cards' ? (
                <>
                    <div className="org-tile-grid">
                        {rows.map((org) => (
                            <OrgCard org={org} key={org.id} />
                        ))}
                    </div>
                    {/* Rule 7: the count is of the whole scope, and the label says so. */}
                    <div className="kpi-foot">
                        Showing <span className="strong">{rows.length}</span> of{' '}
                        <span className="strong">{organizations.length}</span>{' '}
                        {organizations.length === 1 ? 'organization' : 'organizations'}
                    </div>
                </>
            ) : (
                <TableShell count={rows.length} noun="organization">
                    <table className="data-table">
                        <thead>
                            <tr>
                                <SortableHeader
                                    label="Organization"
                                    sortKey="name"
                                    sort={sort}
                                    onSort={toggleSort}
                                />
                                <th style={{ width: 180 }}>Management systems</th>
                                <th style={{ width: 120 }}>Status</th>
                                <SortableHeader
                                    label="Users"
                                    sortKey="users"
                                    sort={sort}
                                    onSort={toggleSort}
                                    width={84}
                                />
                                <SortableHeader
                                    label="Open"
                                    sortKey="open"
                                    sort={sort}
                                    onSort={toggleSort}
                                    width={80}
                                />
                                <SortableHeader
                                    label="Overdue"
                                    sortKey="overdue"
                                    sort={sort}
                                    onSort={toggleSort}
                                    width={92}
                                />
                                <th className="col-mid" style={{ width: 150 }}>
                                    Consultant
                                </th>
                                <SortableHeader
                                    label="Last activity"
                                    sortKey="activity"
                                    sort={sort}
                                    onSort={toggleSort}
                                    width={130}
                                />
                                <th className="col-wide" style={{ width: 120 }}>
                                    Setup
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((org) => (
                                <tr key={org.id}>
                                    <td>
                                        <div className="cell-person">
                                            <OrgAvatar
                                                name={org.name}
                                                status={org.status}
                                                slug={org.slug}
                                            />
                                            <div className="min-w-0">
                                                <Link
                                                    href={`/organizations/${org.slug}`}
                                                    className="cell-name"
                                                    dir="auto"
                                                >
                                                    {org.name}
                                                </Link>
                                                <div className="cell-role mono">{org.slug}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        {org.standardsInUse.length === 0 ? (
                                            <span className="cell-muted">
                                                {org.primaryStandard ?? 'No system chosen'}
                                            </span>
                                        ) : (
                                            <>
                                                <span className="tag">{org.standardsInUse[0]}</span>
                                                {org.standardsInUse.length > 1 && (
                                                    <span className="tag more">
                                                        +{org.standardsInUse.length - 1}
                                                    </span>
                                                )}
                                            </>
                                        )}
                                    </td>
                                    <td>
                                        <OrgStatusBadge status={org.status} />
                                    </td>
                                    <td>
                                        <span className="num">{org.usersCount}</span>
                                    </td>
                                    {/* Rule 5 again, in the densest place it matters: an
                                        unmeasured client must not read as a clean one. */}
                                    <td>
                                        {org.measured ? (
                                            <span className="num">{org.findingsOpen}</span>
                                        ) : (
                                            <span
                                                className="cell-muted"
                                                title="The rollup has not reached this client yet"
                                            >
                                                —
                                            </span>
                                        )}
                                    </td>
                                    <td>
                                        {!org.measured ? (
                                            <span
                                                className="cell-muted"
                                                title="The rollup has not reached this client yet"
                                            >
                                                —
                                            </span>
                                        ) : org.findingsOverdue > 0 ? (
                                            <span className="num is-danger">
                                                {org.findingsOverdue}
                                            </span>
                                        ) : (
                                            <span className="num">0</span>
                                        )}
                                    </td>
                                    <td className="col-mid">
                                        {org.consultants.length === 0 ? (
                                            <span className="cell-muted">Unassigned</span>
                                        ) : (
                                            <span dir="auto">
                                                {org.consultants[0].name}
                                                {org.consultants.length > 1 && (
                                                    <span className="tag more">
                                                        +{org.consultants.length - 1}
                                                    </span>
                                                )}
                                            </span>
                                        )}
                                    </td>
                                    <td>
                                        {org.lastActivityAt === null ? (
                                            <span className="cell-muted">Never</span>
                                        ) : (
                                            <span style={{ fontSize: 12 }}>
                                                {formatRelative(org.lastActivityAt)}
                                            </span>
                                        )}
                                    </td>
                                    <td className="col-wide">
                                        {org.setupCompleted ? (
                                            <span className="status-pill st-active">
                                                <span className="dot" aria-hidden />
                                                Complete
                                            </span>
                                        ) : (
                                            <span className="status-pill st-pending">
                                                <span className="dot" aria-hidden />
                                                In setup
                                            </span>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </TableShell>
            )}
        </PlatformLayout>
    );
}

/**
 * Table or cards.
 *
 * A real radio group rather than two buttons: it is a single choice between exclusive options, and
 * `aria-pressed` on two separate toggles announces them as two independent switches — a screen
 * reader user would hear "table, pressed" and "cards, not pressed" with nothing tying them
 * together.
 */
function ViewToggle({ view, onChange }: { view: ViewMode; onChange: (view: ViewMode) => void }) {
    return (
        <div className="view-toggle" role="radiogroup" aria-label="Layout">
            <button
                type="button"
                role="radio"
                aria-checked={view === 'table'}
                className={view === 'table' ? 'is-on' : undefined}
                onClick={() => onChange('table')}
            >
                <List aria-hidden /> Table
            </button>
            <button
                type="button"
                role="radio"
                aria-checked={view === 'cards'}
                className={view === 'cards' ? 'is-on' : undefined}
                onClick={() => onChange('cards')}
            >
                <LayoutGrid aria-hidden /> Cards
            </button>
        </div>
    );
}
