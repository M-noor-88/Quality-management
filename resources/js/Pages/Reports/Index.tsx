import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    ClipboardCheck,
    FileBarChart,
    FileSpreadsheet,
    FileText,
    Layers,
    ListChecks,
    ScrollText,
    Settings2,
    ShieldCheck,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

import { AppLayout } from '@/Layouts/AppLayout';
import type { ReportCatalogItem, SharedProps } from '@/types';

interface ReportsIndexProps {
    reports: ReportCatalogItem[];
}

/** Icon + tint per register key, so the four cards read as four different questions at a glance. */
const REGISTER_LOOK: Record<string, { icon: LucideIcon; tone: string }> = {
    findings_register: { icon: ClipboardCheck, tone: 'warn' },
    capa_log: { icon: ListChecks, tone: 'primary' },
    compliance_by_standard: { icon: ShieldCheck, tone: 'ok' },
    activity_records: { icon: Layers, tone: 'info' },
};

/**
 * The Reports catalog — `designs/28_reports.html` (archetype A-lite): the register cards on the
 * left, and the two things a reader needs to know before exporting on the right.
 *
 * The mockup also shows a "recent exports" list and a row count on each card. Neither exists: the
 * catalog action returns the four `ReportKey` cases and nothing else, and exports are written to
 * the activity log rather than stored as files. Both are noted in the right-hand column instead of
 * being invented.
 */
export default function ReportsIndex({ reports }: ReportsIndexProps) {
    // The audit log is admin-only server-side (AuditLogController aborts otherwise) — don't offer
    // a link that would 403 for a manager or a contributor.
    const isAdmin = usePage<SharedProps>().props.auth.user?.isAdmin === true;

    return (
        <AppLayout breadcrumbs={[{ label: 'Reports' }]}>
            <Head title="Reports" />

            <div className="page-title-row">
                <div>
                    <div className="page-title">Reports</div>
                    <div className="page-subtitle">
                        The structured registers a certification auditor asks for. Filter one, then
                        export it as a branded PDF or as Excel-ready CSV.
                    </div>
                </div>
            </div>

            <div className="grid-2">
                <div className="stack">
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <FileBarChart />
                                    </span>
                                    Ready-made registers
                                </div>
                                <div className="subtitle">
                                    Each one answers a question an auditor will actually ask
                                </div>
                            </div>
                        </div>
                        <div className="card-body">
                            <div className="grid-2 even">
                                {reports.map((report) => {
                                    const look = REGISTER_LOOK[report.key] ?? {
                                        icon: FileText,
                                        tone: 'primary',
                                    };

                                    return (
                                        <Link
                                            key={report.key}
                                            className="quick-card"
                                            href={`/reports/${report.key}`}
                                        >
                                            <div className={`sq-ic ${look.tone}`} aria-hidden>
                                                <look.icon />
                                            </div>
                                            <div className="qt">{report.title}</div>
                                            <div className="qs">{report.description}</div>
                                            <div
                                                style={{
                                                    display: 'flex',
                                                    alignItems: 'center',
                                                    gap: 6,
                                                    marginTop: 12,
                                                    color: 'var(--primary)',
                                                    fontSize: 12.5,
                                                    fontWeight: 700,
                                                }}
                                            >
                                                Open register <ArrowRight size={14} aria-hidden />
                                            </div>
                                        </Link>
                                    );
                                })}
                            </div>
                        </div>
                    </div>
                </div>

                <div className="stack">
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <Settings2 />
                                    </span>
                                    What lands in a register
                                </div>
                                <div className="subtitle">Controlled from the field setup</div>
                            </div>
                        </div>
                        <div className="card-body">
                            <div style={{ fontSize: 12.5, color: 'var(--ink-soft)', lineHeight: 1.85 }}>
                                The Activity Records register carries only the values of fields marked{' '}
                                <b>Show in report</b>. To change what appears, open the structure setup,
                                find the field, and switch that option
                                {isAdmin ? '.' : ' — an administrator can do this for you.'}
                            </div>
                            {isAdmin && (
                                <Link
                                    className="btn-secondary"
                                    href="/settings/structure"
                                    style={{ width: '100%', justifyContent: 'center', marginTop: 14 }}
                                >
                                    <Settings2 aria-hidden /> Field setup
                                </Link>
                            )}
                        </div>
                    </div>

                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <FileText />
                                    </span>
                                    How exporting works
                                </div>
                                <div className="subtitle">
                                    What you filter is exactly what leaves the system
                                </div>
                            </div>
                        </div>
                        <div className="card-body" style={{ paddingTop: 6 }}>
                            <div className="list-row">
                                <div className="sq-ic danger" aria-hidden>
                                    <FileText />
                                </div>
                                <div className="lr-main">
                                    <div className="lr-title">Branded PDF</div>
                                    <div className="lr-sub">
                                        Carries your organization&rsquo;s name and the filters that
                                        produced it, so the file explains itself
                                    </div>
                                </div>
                            </div>
                            <div className="list-row">
                                <div className="sq-ic ok" aria-hidden>
                                    <FileSpreadsheet />
                                </div>
                                <div className="lr-main">
                                    <div className="lr-title">CSV for Excel</div>
                                    <div className="lr-sub">
                                        Streamed as it is built, so a long register never times out
                                    </div>
                                </div>
                            </div>
                            <div className="list-row">
                                <div className="sq-ic info" aria-hidden>
                                    <ScrollText />
                                </div>
                                <div className="lr-main">
                                    <div className="lr-title">Every export is recorded</div>
                                    <div className="lr-sub">
                                        Data leaving the system is logged with who, what and how many
                                        rows — visible in the audit log
                                    </div>
                                </div>
                                {isAdmin && (
                                    <Link className="toolbar-btn" href="/settings/audit">
                                        View
                                    </Link>
                                )}
                            </div>
                        </div>
                    </div>

                    <div className="note info">
                        <ShieldCheck aria-hidden />
                        <div>
                            Every register is department-scoped to you. An administrator exports the
                            whole organization; everyone else exports only their own departments, and
                            the scope is re-checked on the server for each request.
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
