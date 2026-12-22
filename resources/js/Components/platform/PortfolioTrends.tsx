import { ChartLine, Info } from 'lucide-react';
import { useState } from 'react';

import { ChartArea } from '@/Components/charts/ChartArea';
import type { ChartData } from '@/types';

interface PortfolioTrendsProps {
    trends: {
        findings: ChartData | null;
        orgGrowth: ChartData;
        users: ChartData | null;
        setup: ChartData | null;
    };
    /** Distinct days of history behind the snapshot-based tabs. */
    historyDays: number;
    /**
     * Give the chart a full column's height rather than a strip at the bottom of a card. Used
     * where the card stands alongside a tall rail and would otherwise leave the column short.
     */
    tall?: boolean;
}

interface Tab {
    key: string;
    label: string;
    data: ChartData | null;
    /** What the chart says, for anyone who can't see it. */
    aria: string;
    caption: string;
    /** Turns a raw category key into the short mono label under the chart. */
    format: (category: string) => string;
    points: number;
    /** What the figures count, for the supporting stat line. */
    unit: string;
}

/** `2026-08` → `08`. The year is implied by the run of months. */
function monthLabel(category: string): string {
    return category.slice(5, 7);
}

/**
 * The three numbers a reader takes from a trend line, stated rather than eyeballed off the shape:
 * where it stands now, the highest it reached, and how far it moved across the window.
 *
 * Reading a peak off a chart is guesswork, and "is this the highest it has been?" is the question
 * people actually ask of a trend. Derived from the plotted series only — no extra payload.
 */
function TrendStats({ data, format }: { data: ChartData; format: string }) {
    if (data.type !== 'line' && data.type !== 'bar') {
        return null;
    }

    // The primary series is the subject; a second series (closed findings) is context.
    const values = (data.series[0]?.data ?? []).map((value) => value ?? 0);

    if (values.length < 2) {
        return null;
    }

    const now = values[values.length - 1];
    const first = values[0];
    const peak = Math.max(...values);
    const change = now - first;
    const suffix = data.format === 'percentage' ? '%' : '';

    return (
        <div className="kpi-foot">
            <span className="strong">
                {now}
                {suffix}
            </span>{' '}
            {format} now
            <span className="sep">·</span>
            peak{' '}
            <span className="strong">
                {peak}
                {suffix}
            </span>
            <span className="sep">·</span>
            {change === 0 ? (
                <>unchanged across the window</>
            ) : (
                <>
                    <span className="strong">
                        {change > 0 ? '+' : '−'}
                        {Math.abs(change)}
                        {suffix}
                    </span>{' '}
                    across the window
                </>
            )}
        </div>
    );
}

/** `2026-08-16` → `08-16`. Daily snapshots never span more than a month on screen. */
function dayLabel(category: string): string {
    return category.slice(5);
}

/**
 * The portfolio over time — four questions in one card.
 *
 * These were four separate cards stacked down the page, which cost four card headers, four
 * paddings and a lot of scrolling to compare figures that belong side by side. Tabs put them in one
 * frame at one size: the same content in a quarter of the height, and switching is now a comparison
 * rather than a scroll.
 *
 * A tab whose data has not accrued is **disabled and says why**, rather than hidden — the reader
 * should be able to see that "Users over time" exists and is coming, not wonder whether the Console
 * has one.
 */
export function PortfolioTrends({ trends, historyDays, tall = false }: PortfolioTrendsProps) {
    const tabs: Tab[] = [
        {
            key: 'findings',
            label: 'Findings',
            data: trends.findings,
            aria: 'Open and closed findings across the portfolio, by day',
            caption: 'Open vs. closed across every client workspace, by day.',
            format: dayLabel,
            points: 12,
            unit: 'open findings',
        },
        {
            key: 'growth',
            label: 'Growth',
            data: trends.orgGrowth,
            aria: 'Cumulative organizations onboarded over the last twelve months',
            caption: 'Cumulative client count, month by month. Counted from onboarding dates.',
            format: monthLabel,
            points: 12,
            unit: 'organizations',
        },
        {
            key: 'users',
            label: 'Users',
            data: trends.users,
            aria: 'Total users across the portfolio, by day',
            caption: 'People with an account across every client workspace, by day.',
            format: dayLabel,
            points: 12,
            unit: 'users',
        },
        {
            key: 'setup',
            label: 'Setup',
            data: trends.setup,
            aria: 'Share of clients that have completed setup, by day',
            caption: 'Share of clients that have finished building their quality system.',
            format: dayLabel,
            points: 12,
            unit: 'setup complete',
        },
    ];

    // Open on the first tab that has something to show, so the card is never born empty.
    const [active, setActive] = useState(
        () => tabs.find((tab) => tab.data !== null)?.key ?? 'growth',
    );
    const current = tabs.find((tab) => tab.key === active) ?? tabs[1];

    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <ChartLine />
                        </span>
                        Portfolio over time
                    </div>
                    <div className="subtitle">{current.caption}</div>
                </div>

                <div className="chip-row" role="tablist" aria-label="Portfolio trend">
                    {tabs.map((tab) => (
                        <button
                            key={tab.key}
                            type="button"
                            role="tab"
                            aria-selected={tab.key === active}
                            disabled={tab.data === null}
                            title={
                                tab.data === null
                                    ? 'Needs at least two daily snapshots of the portfolio rollup'
                                    : undefined
                            }
                            className={`chip${tab.key === active ? ' active' : ''}`}
                            onClick={() => setActive(tab.key)}
                        >
                            {tab.label}
                        </button>
                    ))}
                </div>
            </div>

            <div className="card-body">
                {current.data === null ? (
                    <div className="note info">
                        <Info aria-hidden />
                        <div>
                            This trend appears once the hourly rollup has captured two separate
                            days.
                            {historyDays === 0
                                ? ' No snapshots have been recorded yet.'
                                : ` So far it has recorded ${historyDays === 1 ? '1 day' : `${historyDays} days`}.`}
                        </div>
                    </div>
                ) : (
                    <>
                        <ChartArea
                            data={current.data}
                            points={current.points}
                            formatLabel={current.format}
                            ariaLabel={current.aria}
                            height={tall ? 260 : 180}
                        />
                        <TrendStats data={current.data} format={current.unit} />
                    </>
                )}
            </div>
        </div>
    );
}
