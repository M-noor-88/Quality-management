import { Head, Link, router } from '@inertiajs/react';
import {
    Building2,
    CalendarDays,
    CircleCheck,
    Download,
    Inbox,
    Info,
    Mail,
    RotateCcw,
} from 'lucide-react';
import { useMemo, useState } from 'react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { KpiCard } from '@/Components/data/KpiCard';
import { SegmentedTabs, tabId, type SegmentedTab } from '@/Components/ui/SegmentedTabs';
import { PlatformLayout } from '@/Layouts/PlatformLayout';
import { formatDateTime, today } from '@/lib/dates';
import { initials } from '@/lib/initials';
import type { LeadRow } from '@/types';

interface LeadsIndexProps {
    leads: LeadRow[];
    newCount: number;
}

const TAB_IDS = 'leads';
const PANEL_ID = 'leads-panel';

/** UTF-8 byte-order mark — without it Excel reads the export as the local codepage. */
const BOM = String.fromCharCode(0xfeff);

function csvCell(value: string): string {
    return `"${value.replace(/"/g, '""')}"`;
}

/**
 * The contact-us inbox — `designs/10_console_leads.html` (super-admin only).
 *
 * A scannable card list rather than a table, because the message body is the point: you read it,
 * decide, and either onboard the prospect or mark it handled so nobody on the team follows up
 * twice. An enquiry never creates an account by itself — opening one is a deliberate act on the
 * onboarding screen.
 */
export default function LeadsIndex({ leads, newCount }: LeadsIndexProps) {
    const [tab, setTab] = useState(newCount > 0 ? 'new' : 'all');

    const handledCount = leads.filter((lead) => lead.handledAt !== null).length;

    const thisMonth = useMemo(() => {
        const now = new Date();
        const prefix = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;

        return leads.filter((lead) => (lead.createdAt ?? '').startsWith(prefix)).length;
    }, [leads]);

    const visible = useMemo(() => {
        if (tab === 'all') {
            return leads;
        }
        const wantHandled = tab === 'handled';

        return leads.filter((lead) => (lead.handledAt !== null) === wantHandled);
    }, [leads, tab]);

    function toggleHandled(lead: LeadRow) {
        router.patch(`/leads/${lead.id}/handled`, {}, { preserveScroll: true });
    }

    /** Exports exactly the enquiries on screen — the current tab, nothing more. */
    function exportCsv() {
        const header = ['Name', 'Email', 'Company', 'Message', 'Received', 'Status', 'Handled by'];
        const body = visible.map((lead) => [
            lead.name,
            lead.email,
            lead.company ?? '',
            lead.message,
            formatDateTime(lead.createdAt),
            lead.handledAt === null ? 'New' : 'Handled',
            lead.handledBy ?? '',
        ]);
        const rowsCsv = [header, ...body].map((line) => line.map(csvCell).join(',')).join('\r\n');
        const url = URL.createObjectURL(
            new Blob([BOM, rowsCsv], { type: 'text/csv;charset=utf-8' }),
        );
        const link = document.createElement('a');
        link.href = url;
        link.download = `enquiries-${today()}.csv`;
        link.click();
        URL.revokeObjectURL(url);
    }

    const tabs: SegmentedTab[] = [
        { value: 'new', label: 'New', icon: Mail, count: newCount },
        { value: 'handled', label: 'Handled', icon: CircleCheck, count: handledCount },
        { value: 'all', label: 'All', icon: Inbox },
    ];

    return (
        <PlatformLayout breadcrumbs={[{ label: 'Leads' }]}>
            <Head title="Contact enquiries" />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Contact enquiries</div>
                    <div className="page-subtitle">
                        Prospects who wrote in through the marketing site. Follow up, onboard the
                        ones that fit, and mark the rest handled.
                    </div>
                </div>
                <div className="page-actions">
                    <button
                        type="button"
                        className="toolbar-btn"
                        onClick={exportCsv}
                        disabled={visible.length === 0}
                    >
                        <Download aria-hidden /> Export
                    </button>
                </div>
            </div>

            <div className="kpi-grid">
                <KpiCard
                    label="ENQUIRIES"
                    value={leads.length}
                    sub="Received all time"
                    icon={Inbox}
                    tone="primary"
                />
                <KpiCard
                    label="NEW"
                    value={newCount}
                    sub="Waiting for someone to follow up"
                    icon={Mail}
                    tone="warn"
                    modifier={newCount > 0 ? 'urgent' : undefined}
                />
                <KpiCard
                    label="HANDLED"
                    value={handledCount}
                    sub="Followed up and closed out"
                    icon={CircleCheck}
                    tone="success"
                    modifier="highlight"
                />
                <KpiCard
                    label="THIS MONTH"
                    value={thisMonth}
                    sub="Arrived since the first of the month"
                    icon={CalendarDays}
                    tone="info"
                />
            </div>

            <SegmentedTabs
                idBase={TAB_IDS}
                tabs={tabs}
                value={tab}
                onChange={setTab}
                ariaLabel="Filter enquiries"
                sharedPanelId={PANEL_ID}
            />

            {/* One panel, reused by all three tabs — they show the same list, filtered. */}
            <div role="tabpanel" id={PANEL_ID} aria-labelledby={tabId(TAB_IDS, tab)}>
                <div className="grid-2">
                    <div className="stack">
                        {visible.length === 0 ? (
                            <EmptyPanel
                                icon={Inbox}
                                title={tab === 'new' ? 'Nothing waiting' : 'Nothing here'}
                                description={
                                    tab === 'new'
                                        ? 'Every enquiry has been followed up. New contact-us messages land here as they arrive.'
                                        : 'No enquiry matches this filter yet.'
                                }
                            />
                        ) : (
                            visible.map((lead) => {
                                const handled = lead.handledAt !== null;

                                return (
                                    <div className="card" key={lead.id}>
                                        <div className="card-body">
                                            <div className="mb-2.5 flex flex-wrap items-center gap-3">
                                                <div
                                                    className={`cell-avatar${handled ? ' offline' : ''}`}
                                                    style={{ background: 'var(--primary)' }}
                                                    aria-hidden
                                                >
                                                    {initials(lead.name)}
                                                </div>
                                                <div className="min-w-0 flex-1">
                                                    <div
                                                        style={{
                                                            fontSize: 14,
                                                            fontWeight: 700,
                                                            color: 'var(--ink)',
                                                        }}
                                                    >
                                                        {/* Person and company stay separate elements:
                                                            they are two facts, and a reader scanning
                                                            for either should find it on its own. */}
                                                        <span>{lead.name}</span>
                                                        {lead.company !== null && (
                                                            <>
                                                                <span aria-hidden> — </span>
                                                                <span>{lead.company}</span>
                                                            </>
                                                        )}
                                                    </div>
                                                    <a
                                                        className="cell-email"
                                                        href={`mailto:${lead.email}`}
                                                        style={{ marginTop: 3 }}
                                                    >
                                                        {lead.email}
                                                    </a>
                                                </div>
                                                <span
                                                    className={`status-pill ${handled ? 'st-active' : 'st-pending'}`}
                                                >
                                                    <span className="dot" aria-hidden />
                                                    {handled ? 'Handled' : 'New'}
                                                </span>
                                            </div>

                                            <div
                                                style={{
                                                    fontSize: 12.5,
                                                    color: 'var(--ink-soft)',
                                                    lineHeight: 1.8,
                                                    padding: 12,
                                                    background: 'var(--bg)',
                                                    borderRadius: 12,
                                                    whiteSpace: 'pre-line',
                                                }}
                                            >
                                                {lead.message}
                                            </div>

                                            <div className="mt-3 flex flex-wrap items-center gap-2">
                                                <span
                                                    className="mono"
                                                    style={{
                                                        fontSize: 10.5,
                                                        color: 'var(--muted)',
                                                    }}
                                                >
                                                    {formatDateTime(lead.createdAt)}
                                                    {handled && lead.handledBy !== null
                                                        ? ` · handled by ${lead.handledBy}`
                                                        : ''}
                                                </span>
                                                <div className="ms-auto flex flex-wrap gap-2">
                                                    <Link
                                                        className="toolbar-btn"
                                                        href={`/organizations/create?name=${encodeURIComponent(lead.company ?? lead.name)}`}
                                                    >
                                                        <Building2 aria-hidden /> Onboard as
                                                        organization
                                                    </Link>
                                                    {handled ? (
                                                        <button
                                                            type="button"
                                                            className="toolbar-btn"
                                                            onClick={() => toggleHandled(lead)}
                                                        >
                                                            <RotateCcw aria-hidden /> Reopen
                                                        </button>
                                                    ) : (
                                                        <button
                                                            type="button"
                                                            className="btn-add"
                                                            onClick={() => toggleHandled(lead)}
                                                        >
                                                            <CircleCheck aria-hidden /> Mark handled
                                                        </button>
                                                    )}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                );
                            })
                        )}
                    </div>

                    <div className="stack">
                        <div className="card">
                            <div className="card-header">
                                <div className="card-title-block">
                                    <div className="title">
                                        <span className="title-ic" aria-hidden>
                                            <Inbox />
                                        </span>
                                        How an enquiry is handled
                                    </div>
                                    <div className="subtitle">Three steps, in this order</div>
                                </div>
                            </div>
                            <div className="card-body">
                                <div className="timeline">
                                    <div className="tl-item">
                                        <div className="tl-t">Reach out to the sender</div>
                                        <div className="tl-d">
                                            Confirm the user count and which management system they
                                            need before opening an account.
                                        </div>
                                    </div>
                                    <div className="tl-item">
                                        <div className="tl-t">Onboard them as an organization</div>
                                        <div className="tl-d">
                                            The button on each enquiry opens the onboarding screen
                                            with the company name already filled in.
                                        </div>
                                    </div>
                                    <div className="tl-item ok">
                                        <div className="tl-t">Mark the enquiry handled</div>
                                        <div className="tl-d">
                                            It records who closed it and when, so nobody on the team
                                            follows up a second time.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="note info">
                            <Info aria-hidden />
                            <div>
                                Enquiries arrive from the contact form on the public QMS site. An
                                enquiry never creates an account by itself — onboarding is always a
                                deliberate decision taken from this screen.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </PlatformLayout>
    );
}
