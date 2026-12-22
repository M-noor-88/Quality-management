import { Link } from '@inertiajs/react';
import { ListChecks, TriangleAlert } from 'lucide-react';

import type { CoverageStandardRow } from '@/types';

/**
 * Which standards the portfolio runs, against how many consultants have ever been assigned to a
 * client running each — the practice's bus factor.
 *
 * If nine clients run ISO 45001 and one consultant has ever touched a 45001 client, that is a
 * single point of failure the firm should see before it becomes a resignation letter.
 *
 * The consultant figure is **assignment, not credential**: nothing in QMS records who is certified
 * in what, so the column says what it actually measures and the caption says so out loud. Inventing
 * a "qualified consultants" number from an assignment table would be a lie the page could not back.
 */
export function CoverageStandards({ rows }: { rows: CoverageStandardRow[] }) {
    if (rows.length === 0) {
        return null;
    }

    const exposed = rows.filter((row) => row.clients > 1 && row.consultants < 2);

    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <ListChecks />
                        </span>
                        Standards depth
                    </div>
                    <div className="subtitle">
                        How many consultants are assigned to a client running each standard.
                    </div>
                </div>
                <Link href="/standards" className="type-tag">
                    Catalog
                </Link>
            </div>

            <div className="card-body">
                {exposed.length > 0 && (
                    <div className="note warn" style={{ marginBottom: 14 }}>
                        <TriangleAlert aria-hidden />
                        <div>
                            <b>
                                {exposed.length}{' '}
                                {exposed.length === 1 ? 'standard rests' : 'standards rest'} on a
                                single consultant
                            </b>{' '}
                            — {exposed.map((row) => row.code).join(', ')}.
                        </div>
                    </div>
                )}

                <table className="data-table">
                    <thead>
                        <tr>
                            <th>Standard</th>
                            <th>Clients</th>
                            <th>Consultants</th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((row) => (
                            <tr key={row.code}>
                                <td>
                                    <span className="cell-name">{row.code}</span>
                                </td>
                                <td>
                                    <span className="cell-count">{row.clients}</span>
                                </td>
                                <td>
                                    {row.consultants === 0 ? (
                                        <span className="status-pill st-rejected">
                                            <span className="dot" aria-hidden />
                                            nobody
                                        </span>
                                    ) : row.clients > 1 && row.consultants < 2 ? (
                                        <span className="status-pill st-pending">
                                            <span className="dot" aria-hidden />1 only
                                        </span>
                                    ) : (
                                        <span className="cell-count">{row.consultants}</span>
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>

                <div className="kpi-foot">
                    Counted from assignments, not certifications — QMS does not record who is
                    qualified in what.
                </div>
            </div>
        </div>
    );
}
