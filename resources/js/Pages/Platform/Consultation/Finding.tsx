import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    Building2,
    ClipboardList,
    Database,
    Info,
    MessagesSquare,
    ScrollText,
    TriangleAlert,
} from 'lucide-react';

import { CommentComposer } from '@/Components/findings/CommentComposer';
import { CommentThread } from '@/Components/findings/CommentThread';
import { FindingSeverityBadge } from '@/Components/findings/FindingSeverityBadge';
import { FindingStatusBadge } from '@/Components/findings/FindingStatusBadge';
import { PlatformLayout } from '@/Layouts/PlatformLayout';
import { formatDate } from '@/lib/dates';
import type { ConsultationFinding, ConsultationOrg } from '@/types';

interface FindingProps {
    organization: ConsultationOrg;
    finding: ConsultationFinding;
}

/**
 * A client's finding, read-only from the Console (archetype C — it mirrors the tenant finding
 * detail in `designs/24_finding_detail.html`, which has no Console counterpart of its own).
 *
 * The consultant reads the record and joins the discussion; the finding itself, its corrective
 * action and its evidence are untouchable from here. That is not a hidden button — no such
 * route is exposed to the platform guard at all, and the comment endpoint is the only write.
 */
export default function Finding({ organization, finding }: FindingProps) {
    const commentUrl = `/consultation/${organization.slug}/findings/${finding.id}/comments`;

    return (
        <PlatformLayout
            breadcrumbs={[
                { label: 'Consultation', href: '/consultation' },
                { label: organization.name, href: `/consultation/${organization.slug}` },
                { label: `#${finding.id}` },
            ]}
        >
            <Head title={finding.title} />

            <div className="page-title-row">
                <div>
                    <div className="page-title">{finding.title}</div>
                    <div className="page-subtitle">
                        <span className="mono">#{finding.id}</span> · {organization.name} ·
                        read-only review
                    </div>
                </div>
                <div className="page-actions">
                    <span className="status-pill st-info">
                        <span className="dot" aria-hidden />
                        Read only
                    </span>
                    <Link className="toolbar-btn" href={`/consultation/${organization.slug}`}>
                        <ArrowLeft aria-hidden /> Back to client
                    </Link>
                </div>
            </div>

            <div className="chip-row" style={{ marginBottom: 16 }}>
                <FindingSeverityBadge severity={finding.severity} />
                <FindingStatusBadge status={finding.status} />
                {finding.isOverdue && (
                    <span className="status-pill st-rejected">
                        <span className="dot" aria-hidden />
                        Overdue
                    </span>
                )}
            </div>

            <div className="grid-2">
                <div className="stack">
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <ClipboardList />
                                    </span>
                                    Finding details
                                </div>
                                <div className="subtitle">As recorded by the client’s own team</div>
                            </div>
                        </div>
                        <div className="card-body">
                            <div className="info-grid">
                                <div className="info-item">
                                    <div className="il">MANAGEMENT SYSTEM</div>
                                    <div className="iv">{finding.managementSystem ?? '—'}</div>
                                </div>
                                <div className="info-item">
                                    <div className="il">DEPARTMENT</div>
                                    <div className="iv">{finding.department ?? '—'}</div>
                                </div>
                                <div className="info-item">
                                    <div className="il">CLAUSE</div>
                                    <div className="iv mono">{finding.clauseRef ?? '—'}</div>
                                </div>
                                <div className="info-item">
                                    <div className="il">OWNER</div>
                                    <div className="iv">{finding.owner ?? 'Unassigned'}</div>
                                </div>
                                <div className="info-item">
                                    <div className="il">RAISED BY</div>
                                    <div className="iv">{finding.raisedBy ?? '—'}</div>
                                </div>
                                <div className="info-item">
                                    <div className="il">RAISED ON</div>
                                    <div className="iv mono">{formatDate(finding.createdAt)}</div>
                                </div>
                                <div className="info-item">
                                    <div className="il">DUE</div>
                                    <div
                                        className="iv mono"
                                        style={
                                            finding.isOverdue
                                                ? { color: 'var(--danger-ink)', fontWeight: 700 }
                                                : undefined
                                        }
                                    >
                                        {formatDate(finding.dueDate)}
                                    </div>
                                </div>
                            </div>

                            {finding.description !== null && finding.description.trim() !== '' && (
                                <>
                                    <div className="divider" />
                                    <div className="il">DESCRIPTION</div>
                                    <div
                                        style={{
                                            marginTop: 8,
                                            fontSize: 12.5,
                                            color: 'var(--ink-soft)',
                                            lineHeight: 1.8,
                                            whiteSpace: 'pre-line',
                                        }}
                                    >
                                        {finding.description}
                                    </div>
                                </>
                            )}
                        </div>
                    </div>

                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <MessagesSquare />
                                    </span>
                                    Discussion
                                </div>
                                <div className="subtitle">
                                    {finding.comments.length === 0
                                        ? 'Nothing said on this finding yet'
                                        : `${finding.comments.length} message${finding.comments.length === 1 ? '' : 's'} between the client and their consultant`}
                                </div>
                            </div>
                        </div>
                        <div className="card-body">
                            <CommentThread comments={finding.comments} />
                            <CommentComposer postUrl={commentUrl} label="Add comment" />
                        </div>
                    </div>
                </div>

                <div className="stack">
                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <Info />
                                    </span>
                                    What you can do here
                                </div>
                                <div className="subtitle">The limits of consultation access</div>
                            </div>
                        </div>
                        <div className="card-body">
                            <div className="note info">
                                <MessagesSquare aria-hidden />
                                <div>
                                    A comment you post is attributed to you as a QMS consultant and
                                    notifies the finding’s owner inside their workspace.
                                </div>
                            </div>
                            <div className="note" style={{ marginTop: 12 }}>
                                <TriangleAlert aria-hidden />
                                <div>
                                    The finding, its corrective action and its evidence belong to
                                    the client. Only their own team can change the record or close
                                    it — and it cannot close before verification.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="card">
                        <div className="card-header">
                            <div className="card-title-block">
                                <div className="title">
                                    <span className="title-ic" aria-hidden>
                                        <Building2 />
                                    </span>
                                    {organization.name}
                                </div>
                                <div className="subtitle">Elsewhere in this client’s workspace</div>
                            </div>
                        </div>
                        <div className="card-body" style={{ paddingTop: 6 }}>
                            <Link className="list-link" href={`/consultation/${organization.slug}`}>
                                <div className="sq-ic primary" aria-hidden>
                                    <ScrollText />
                                </div>
                                <div className="lr-main">
                                    <div className="lr-title">All findings and recommendations</div>
                                    <div className="lr-sub">
                                        The client’s overview, findings list and your notes board
                                    </div>
                                </div>
                            </Link>
                            <Link
                                className="list-link"
                                href={`/consultation/${organization.slug}/records`}
                            >
                                <div className="sq-ic info" aria-hidden>
                                    <Database />
                                </div>
                                <div className="lr-main">
                                    <div className="lr-title">Data records</div>
                                    <div className="lr-sub">
                                        The activity data behind the finding, read-only
                                    </div>
                                </div>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </PlatformLayout>
    );
}
