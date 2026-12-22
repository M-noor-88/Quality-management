import { Head, router } from '@inertiajs/react';
import {
    BadgeCheck,
    CheckCircle2,
    CircleDot,
    Eye,
    MessagesSquare,
    ScrollText,
    Search,
    SearchX,
    UserCheck,
} from 'lucide-react';
import { useMemo, useState } from 'react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { RevealList } from '@/Components/data/RevealList';
import { SegmentedTabs, panelId, tabId } from '@/Components/ui/SegmentedTabs';
import { AppLayout } from '@/Layouts/AppLayout';
import { formatDate, formatDateTime } from '@/lib/dates';
import { initials } from '@/lib/initials';
import type { ConsultationNote, NoteStatus } from '@/types';

interface IndexProps {
    notes: ConsultationNote[];
    filters: { status: string | null; managementSystemId: number | null };
    standards: { id: number; name: string }[];
    statuses: { value: string; label: string }[];
}

const TABS_ID = 'consultation';

const STATUS_PILL: Record<NoteStatus, { label: string; pill: string }> = {
    open: { label: 'Not acknowledged', pill: 'st-pending' },
    acknowledged: { label: 'Acknowledged', pill: 'st-active' },
};

const BODY_BLOCK = {
    fontSize: 12.5,
    color: 'var(--ink-soft)',
    lineHeight: 1.85,
    padding: 13,
    background: 'var(--bg)',
    borderRadius: 12,
    whiteSpace: 'pre-line',
} as const;

/**
 * Consultation — `designs/26_ws_consultation.html`. The recommendations the QMS consultant
 * assigned to this organization has written, and the acknowledgement that records the org read
 * them.
 *
 * Status and standard stay **server-side filters** (the controller already scopes the query and
 * owns the URL state); the text search is client-side over what came back. Because a filtered
 * response is a subset, the consultant panel counts what is in *this view* rather than claiming a
 * total it cannot see. The route itself is gated by `rbac:close`, so only an admin or manager is
 * here.
 *
 * The list opens on the five newest and reveals the rest inside a bounded scroller, so the two
 * side panels stay reachable no matter how long the consultant has been writing.
 */
export default function Index({ notes, filters, standards, statuses }: IndexProps) {
    const [query, setQuery] = useState('');

    function applyFilter(next: Partial<IndexProps['filters']>) {
        const merged = { ...filters, ...next };

        router.get(
            '/settings/consultation',
            {
                status: merged.status ?? undefined,
                management_system_id: merged.managementSystemId ?? undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function acknowledge(note: ConsultationNote) {
        router.post(`/settings/consultation/${note.id}/acknowledge`, {}, { preserveScroll: true });
    }

    const visible = useMemo(() => {
        const term = query.trim().toLowerCase();
        if (term === '') {
            return notes;
        }

        return notes.filter(
            (note) =>
                note.title.toLowerCase().includes(term) ||
                note.body.toLowerCase().includes(term) ||
                note.author.toLowerCase().includes(term),
        );
    }, [notes, query]);

    /** Who wrote what is in front of you — derived, so it never claims more than the page holds. */
    const authors = useMemo(() => {
        const byName = new Map<string, { name: string; count: number; latest: string | null }>();

        for (const note of notes) {
            const entry = byName.get(note.author) ?? { name: note.author, count: 0, latest: null };
            entry.count += 1;
            if (
                note.createdAt !== null &&
                (entry.latest === null || note.createdAt > entry.latest)
            ) {
                entry.latest = note.createdAt;
            }
            byName.set(note.author, entry);
        }

        return [...byName.values()].sort((a, b) => b.count - a.count);
    }, [notes]);

    const tab = filters.status ?? 'all';

    return (
        <AppLayout
            breadcrumbs={[{ label: 'Settings' }, { label: 'Consultation' }]}
            search={{ placeholder: 'Search recommendations…', value: query, onChange: setQuery }}
        >
            <Head title="Consultation" />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Consultation</div>
                    <div className="page-subtitle">
                        Recommendations from the QMS consultant assigned to your account.
                        Acknowledge each one once you have read it.
                    </div>
                </div>
            </div>

            <SegmentedTabs
                idBase={TABS_ID}
                ariaLabel="Filter recommendations by status"
                value={tab}
                onChange={(value) => applyFilter({ status: value === 'all' ? null : value })}
                sharedPanelId={panelId(TABS_ID, 'notes')}
                tabs={[
                    { value: 'all', label: 'All', icon: ScrollText },
                    ...statuses.map((status) => ({
                        value: status.value,
                        label: status.value === 'open' ? 'Not acknowledged' : status.label,
                        icon: status.value === 'open' ? CircleDot : BadgeCheck,
                    })),
                ]}
            />

            <div className="filter-toolbar">
                <div className="search-box">
                    <Search aria-hidden />
                    <input
                        type="search"
                        value={query}
                        placeholder="Search by title, text or author…"
                        aria-label="Search recommendations"
                        onChange={(event) => setQuery(event.target.value)}
                    />
                </div>
                {standards.length > 0 && (
                    <div className="chip-row" role="group" aria-label="Management system">
                        <button
                            type="button"
                            className={`chip${filters.managementSystemId === null ? ' active' : ''}`}
                            aria-pressed={filters.managementSystemId === null}
                            onClick={() => applyFilter({ managementSystemId: null })}
                        >
                            All systems
                        </button>
                        {standards.map((standard) => (
                            <button
                                key={standard.id}
                                type="button"
                                className={`chip${filters.managementSystemId === standard.id ? ' active' : ''}`}
                                aria-pressed={filters.managementSystemId === standard.id}
                                onClick={() => applyFilter({ managementSystemId: standard.id })}
                            >
                                {standard.name}
                            </button>
                        ))}
                    </div>
                )}
            </div>

            <div className="grid-2">
                <div
                    id={panelId(TABS_ID, 'notes')}
                    role="tabpanel"
                    aria-labelledby={tabId(TABS_ID, tab)}
                >
                    {notes.length === 0 ? (
                        <EmptyPanel
                            icon={MessagesSquare}
                            title="No consultation notes"
                            description="When your consultant writes a recommendation it appears here, and you are notified. Widen the filters above if you are expecting one."
                        />
                    ) : visible.length === 0 ? (
                        <EmptyPanel
                            icon={SearchX}
                            title="No recommendation matches that search"
                            description="Try another word, or clear the search to see everything in this tab."
                            action={
                                <button
                                    type="button"
                                    className="btn-add"
                                    onClick={() => setQuery('')}
                                >
                                    Clear search
                                </button>
                            }
                        />
                    ) : (
                        <RevealList
                            items={visible}
                            noun="recommendations"
                            regionLabel="All recommendations"
                            maxHeight={620}
                        >
                            {(note) => (
                                <div className="card" key={note.id}>
                                    <div className="card-body">
                                        <div
                                            className="chip-row"
                                            style={{ alignItems: 'center', marginBottom: 10 }}
                                        >
                                            <span
                                                style={{
                                                    fontSize: 14,
                                                    fontWeight: 700,
                                                    color: 'var(--ink)',
                                                }}
                                            >
                                                {note.title}
                                            </span>
                                            {note.managementSystem !== null && (
                                                <span className="type-tag">
                                                    {note.managementSystem}
                                                </span>
                                            )}
                                            <span
                                                className={`status-pill ${STATUS_PILL[note.status].pill}`}
                                                style={{ marginInlineStart: 'auto' }}
                                            >
                                                <span className="dot" aria-hidden />
                                                {STATUS_PILL[note.status].label}
                                            </span>
                                        </div>

                                        <div style={BODY_BLOCK}>{note.body}</div>

                                        <div
                                            className="chip-row"
                                            style={{ alignItems: 'center', marginTop: 12 }}
                                        >
                                            <span className="field-hint" style={{ marginTop: 0 }}>
                                                {note.author} — QMS consultant
                                                {note.createdAt === null
                                                    ? ''
                                                    : ` · ${formatDateTime(note.createdAt)}`}
                                            </span>
                                            <span style={{ marginInlineStart: 'auto' }}>
                                                {note.status === 'open' ? (
                                                    <button
                                                        type="button"
                                                        className="btn-add"
                                                        onClick={() => acknowledge(note)}
                                                    >
                                                        <CheckCircle2 aria-hidden /> Acknowledge
                                                    </button>
                                                ) : (
                                                    <span
                                                        className="field-hint"
                                                        style={{ marginTop: 0 }}
                                                    >
                                                        {`Acknowledged by ${note.acknowledgedBy ?? '—'}${
                                                            note.acknowledgedAt === null
                                                                ? ''
                                                                : ` on ${formatDateTime(note.acknowledgedAt)}`
                                                        }`}
                                                    </span>
                                                )}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            )}
                        </RevealList>
                    )}
                </div>

                <div className="stack">
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <UserCheck />
                                    </span>
                                    Your consultant
                                </div>
                                <div className="subtitle">
                                    Assigned to your account by QMS — they cannot be changed from
                                    here
                                </div>
                            </div>
                        </div>
                        <div className="card-body" style={{ paddingTop: 6 }}>
                            {authors.length === 0 ? (
                                <div className="note">
                                    <UserCheck aria-hidden />
                                    <div>
                                        No consultant has written to you yet. One is assigned from
                                        the QMS Console.
                                    </div>
                                </div>
                            ) : (
                                authors.map((author) => (
                                    <div className="list-row" key={author.name}>
                                        <div
                                            className="cell-avatar"
                                            style={{ background: 'var(--accent)' }}
                                            aria-hidden
                                        >
                                            {initials(author.name)}
                                        </div>
                                        <div className="lr-main">
                                            <div className="lr-title">{author.name}</div>
                                            <div className="lr-sub">
                                                {author.count} recommendation
                                                {author.count === 1 ? '' : 's'} in this view
                                            </div>
                                        </div>
                                        {author.latest !== null && (
                                            <span className="lr-meta">
                                                {formatDate(author.latest)}
                                            </span>
                                        )}
                                    </div>
                                ))
                            )}
                        </div>
                    </div>

                    <div className="note info">
                        <Eye aria-hidden />
                        <div>
                            Your consultant reads your data. They enter no records, change nothing
                            in your system structure, and never close a finding on your behalf.
                        </div>
                    </div>

                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <BadgeCheck />
                                    </span>
                                    Why acknowledge
                                </div>
                                <div className="subtitle">What the stamp is worth in an audit</div>
                            </div>
                        </div>
                        <div className="card-body">
                            <div
                                style={{
                                    fontSize: 12.5,
                                    color: 'var(--ink-soft)',
                                    lineHeight: 1.85,
                                }}
                            >
                                Acknowledging writes your name and the date into the audit log. It
                                shows a certification body that the organization receives advisory
                                guidance and engages with it — even where you decide to take a
                                different route.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
