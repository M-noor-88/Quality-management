import { Link } from '@inertiajs/react';
import { HardDrive } from 'lucide-react';

import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { OrgAvatar } from '@/Components/platform/OrgAvatar';

import { formatBytes } from '@/lib/bytes';
import type { HealthStorage as HealthStoragePayload } from '@/types';

/**
 * Evidence storage across the portfolio, and who is carrying it.
 *
 * **This panel deliberately renders no verdict.** Every other figure on the page is green, amber or
 * red; this one is neither, and forcing it into that scale would be a lie in one of two directions.
 * Rising evidence volume is clients using the product — the outcome the firm is selling — *and* a
 * cost against a hosting quota. Colouring growth red condemns success; colouring it green ignores a
 * disk filling up. Nothing in the system records the hosting plan, so there is no denominator to
 * measure against either, and a percentage-of-capacity gauge would be invented precision (rule 8).
 *
 * So it states the figure, the measured change, and the clients that account for it — and leaves
 * the judgement to the person who knows what the hosting plan allows.
 *
 * The figure is **evidence files only**, not the size of the database, and the panel says so rather
 * than letting "storage" be read as the whole footprint.
 */
export function HealthStorage({ storage }: { storage: HealthStoragePayload }) {
    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <HardDrive />
                        </span>
                        Evidence storage
                    </div>
                    <div className="subtitle">
                        Uploaded evidence files across the portfolio, measured at the last rollup.
                    </div>
                </div>
            </div>

            <div className="card-body">
                {!storage.measured ? (
                    <EmptyPanel
                        icon={HardDrive}
                        title="Not measured yet"
                        description="File sizes are collected by the hourly rollup. This fills in after its first run — a zero here would be a default, not a measurement."
                        inset
                    />
                ) : (
                    <>
                        <div className="health-figure">
                            <span className="hf-value">{formatBytes(storage.totalBytes)}</span>
                            {/* Rule 2: the span actually measured, never the window we asked for.
                                Rule 1: no change is stated at all until two snapshots exist. */}
                            <span className="hf-change">
                                {storage.growthBytes === null ? (
                                    'No trend yet — needs two daily snapshots'
                                ) : (
                                    <>
                                        {storage.growthBytes >= 0 ? '+' : '−'}
                                        {formatBytes(Math.abs(storage.growthBytes))} over{' '}
                                        {storage.spanDays === 1
                                            ? '1 day'
                                            : `${storage.spanDays} days`}
                                    </>
                                )}
                            </span>
                        </div>

                        {storage.top.length === 0 ? (
                            <div className="note info">
                                <HardDrive aria-hidden />
                                <div>
                                    No client has uploaded evidence yet. Across {storage.scope}{' '}
                                    {storage.scope === 1 ? 'client' : 'clients'}, that is a
                                    measurement — not a missing one.
                                </div>
                            </div>
                        ) : (
                            <>
                                <table className="data-table">
                                    <thead>
                                        <tr>
                                            <th scope="col">Client</th>
                                            <th scope="col" className="col-mid">
                                                Share
                                            </th>
                                            <th scope="col" style={{ textAlign: 'end' }}>
                                                Evidence
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {storage.top.map((client) => (
                                            <tr key={client.id}>
                                                <td>
                                                    <div className="cell-person">
                                                        <OrgAvatar
                                                            name={client.name}
                                                            status={client.status}
                                                            slug={client.slug}
                                                        />
                                                        {/* Rule 16: production names are Arabic
                                                            inside an LTR layout and must be
                                                            isolated. */}
                                                        <Link
                                                            href={`/organizations/${client.slug}`}
                                                            className="cell-name"
                                                            dir="auto"
                                                        >
                                                            {client.name}
                                                        </Link>
                                                    </div>
                                                </td>
                                                <td className="col-mid">
                                                    <div className="bar">
                                                        <span
                                                            style={{ width: `${client.share}%` }}
                                                        />
                                                    </div>
                                                </td>
                                                <td className="mono" style={{ textAlign: 'end' }}>
                                                    {formatBytes(client.bytes)}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>

                                <div className="kpi-foot">
                                    {/* Rule 7: the total is of the whole scope, and the label says
                                        so — the table above is only the clients that carry any. */}
                                    <span className="strong">{storage.clients}</span> of{' '}
                                    <span className="strong">{storage.scope}</span>{' '}
                                    {storage.scope === 1 ? 'client carries' : 'clients carry'}{' '}
                                    evidence. Archived files still occupy disk, so they are counted
                                    here; this is evidence only, not the size of the database.
                                </div>
                            </>
                        )}
                    </>
                )}
            </div>
        </div>
    );
}
