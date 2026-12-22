import { router } from '@inertiajs/react';
import { ExternalLink, FileText, ImageIcon, Lock } from 'lucide-react';

import { EvidenceUpload } from '@/Components/forms/EvidenceUpload';
import { formatBytes } from '@/lib/bytes';
import type { EvidenceNode } from '@/types';

interface FindingEvidenceProps {
    findingId: number;
    evidence: EvidenceNode[];
    canAttach: boolean;
}

/**
 * Evidence on a finding (`designs/24_finding_detail.html`, the evidence card): the attached files
 * as `.list-row`s, plus the upload control when the user may attach.
 *
 * A finding cannot be closed without at least one live evidence file (R17), so the empty state
 * says that rather than just reporting emptiness. Files are private — each row links to a
 * temporary signed URL, never a public path. Inertia reloads on attach, so the list refreshes and
 * the control resets by itself.
 */
export function FindingEvidence({ findingId, evidence, canAttach }: FindingEvidenceProps) {
    function attach(id: number | null) {
        if (id === null) {
            return;
        }
        router.post(`/findings/${findingId}/evidence`, { evidence_id: id }, { preserveScroll: true });
    }

    return (
        <>
            {evidence.length === 0 ? (
                <div className="note" style={{ marginTop: 12 }}>
                    <Lock aria-hidden />
                    <div>
                        Nothing attached yet. This finding cannot be closed until it — or one of its
                        corrective actions — carries at least one file.
                    </div>
                </div>
            ) : (
                evidence.map((file) => (
                    <div className="list-row" key={file.id}>
                        <div className={`sq-ic ${file.isImage ? 'info' : 'primary'}`} aria-hidden>
                            {file.isImage ? <ImageIcon /> : <FileText />}
                        </div>
                        <div className="lr-main">
                            <div className="lr-title ltr">{file.originalName}</div>
                            <div className="lr-sub">
                                {file.mimeType} · {formatBytes(file.sizeBytes)}
                            </div>
                        </div>
                        <a
                            className="toolbar-btn"
                            href={file.downloadUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label={`Open ${file.originalName} in a new tab`}
                        >
                            <ExternalLink aria-hidden /> Open
                        </a>
                    </div>
                ))
            )}

            {canAttach && (
                <div style={{ marginTop: 14 }}>
                    <EvidenceUpload value={null} onChange={attach} />
                </div>
            )}
        </>
    );
}
