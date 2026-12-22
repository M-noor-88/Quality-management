import { ShieldCheck } from 'lucide-react';

import { DonutChart, type DonutSlice } from '@/Components/charts/DonutChart';
import type { StandardShare } from '@/types';

interface ManagementSystemsProps {
    rows: StandardShare[];
    /** Clients in scope — the denominator the shares are of. */
    organizations: number;
}

/** Slices past this are grouped, so the donut never becomes unreadable. */
const MAX_SLICES = 5;

/**
 * Which ISO systems the portfolio runs, as a donut.
 *
 * It was a stack of progress bars, which was the wrong shape for the question: every bar sat at or
 * near 100% because most clients run most of what they have chosen, so the column of near-full bars
 * showed no contrast at all. The interesting fact is the **mix** — which systems dominate the book
 * of work — and a mix is what a donut is for. The hole carries the count of distinct systems, so
 * the chart answers "what is the split" and "how many are there" at once.
 *
 * Colours come from the theme sequence, so this follows the palette switcher like the rest of the
 * page. Beyond five systems the tail is grouped rather than the palette growing — past that nobody
 * can tell the slices apart anyway.
 *
 * One number needs care: a client running two systems is counted in **both** slices, so the slice
 * values sum to more than the client count. The note under the chart says so rather than leaving
 * the reader to work out why the percentages exceed 100.
 */
export function ManagementSystems({ rows, organizations }: ManagementSystemsProps) {
    const head = rows.slice(0, MAX_SLICES);
    const tail = rows.slice(MAX_SLICES);

    const slices: DonutSlice[] = head.map((row) => ({
        label: row.label,
        value: row.count,
        hint: `${row.percent}% of clients`,
    }));

    if (tail.length > 0) {
        slices.push({
            label: `${tail.length} more`,
            value: tail.reduce((sum, row) => sum + row.count, 0),
            hint: tail.map((row) => row.label).join(', '),
        });
    }

    // Activations, not clients: the sum overshoots the client count wherever a client runs more
    // than one system, and that is exactly the fact the note below explains.
    const activations = rows.reduce((sum, row) => sum + row.count, 0);
    const multiSystem = activations > organizations;

    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <ShieldCheck />
                        </span>
                        Management systems
                    </div>
                    <div className="subtitle">The mix of ISO systems across the book of work.</div>
                </div>
                <span className="type-tag">{rows.length} in use</span>
            </div>

            <div className="card-body">
                {rows.length === 0 ? (
                    <div className="note info">
                        <ShieldCheck aria-hidden />
                        <div>
                            No client has activated a management system yet — choosing one is the
                            first step of setup.
                        </div>
                    </div>
                ) : (
                    <>
                        <DonutChart
                            slices={slices}
                            centreValue={String(rows.length)}
                            centreLabel={rows.length === 1 ? 'system' : 'systems'}
                            ariaLabel={`Management systems in use: ${rows
                                .map((row) => `${row.label}, ${row.count} clients`)
                                .join('; ')}`}
                        />

                        <div className="kpi-foot">
                            <span className="strong">{activations}</span>{' '}
                            {activations === 1 ? 'activation' : 'activations'} across{' '}
                            <span className="strong">{organizations}</span>{' '}
                            {organizations === 1 ? 'client' : 'clients'}
                            {multiSystem && (
                                <>
                                    <span className="sep">·</span>a client running more than one
                                    system is counted in each slice
                                </>
                            )}
                        </div>
                    </>
                )}
            </div>
        </div>
    );
}
