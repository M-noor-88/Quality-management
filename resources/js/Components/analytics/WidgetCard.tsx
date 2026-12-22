import { router } from '@inertiajs/react';
import { ChartColumnBig, Pencil, RefreshCw, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { ChartRenderer, isChartEmpty } from '@/Components/charts/ChartRenderer';
import { EmptyPanel } from '@/Components/data/EmptyPanel';
import { useConfirm } from '@/Components/ui/confirm';
import { Skeleton } from '@/Components/ui/skeleton';
import { useChartData } from '@/hooks/useChartData';
import type { TimeFilter, WidgetNode } from '@/types';

interface WidgetCardProps {
    widget: WidgetNode;
    onEdit: (widget: WidgetNode) => void;
}

const TIME_FILTERS: { value: TimeFilter; label: string }[] = [
    { value: 'all_time', label: 'All time' },
    { value: 'monthly', label: 'Monthly' },
    { value: 'quarterly', label: 'Quarterly' },
    { value: 'yearly', label: 'Yearly' },
];

/**
 * One widget rendered live — `designs/32_analytics.html`'s `.widget-card`: name + source, the
 * runtime controls (time grouping and a from/to range), row actions, and the chart itself fed by
 * the server-cached ChartData endpoint.
 *
 * The grouping and dates are *view-time* overrides — they re-fetch but never touch the stored
 * widget, so two people can read the same widget over different periods. All four states are
 * wired: loading skeleton, error + retry, empty, data.
 */
export function WidgetCard({ widget, onEdit }: WidgetCardProps) {
    const [grouping, setGrouping] = useState<TimeFilter>(widget.timeFilter);
    const [from, setFrom] = useState('');
    const [to, setTo] = useState('');
    const { data, loading, error, reload } = useChartData(widget.id, {
        timeFilter: grouping,
        from: from || undefined,
        to: to || undefined,
    });
    const confirm = useConfirm();

    async function destroy() {
        const ok = await confirm({
            title: `Delete ${widget.name}?`,
            description:
                'It disappears from this page and from every dashboard it was placed on. The fields and calculated fields behind it are untouched.',
            confirmLabel: 'Delete',
            destructive: true,
        });
        if (ok) {
            router.delete(`/analytics/widgets/${widget.id}`, {
                preserveScroll: true,
                preserveState: true,
            });
        }
    }

    return (
        <div className="widget-card">
            <div className="w-head">
                <div style={{ minWidth: 0 }}>
                    <div className="w-name">{widget.name}</div>
                    <div className="w-src">{widget.sourceLabel}</div>
                </div>
                <div className="node-actions">
                    <button
                        type="button"
                        className="row-menu-btn"
                        title={`Edit ${widget.name}`}
                        aria-label={`Edit ${widget.name}`}
                        onClick={() => onEdit(widget)}
                    >
                        <Pencil aria-hidden />
                    </button>
                    <button
                        type="button"
                        className="row-menu-btn"
                        title={`Delete ${widget.name}`}
                        aria-label={`Delete ${widget.name}`}
                        onClick={destroy}
                    >
                        <Trash2 aria-hidden />
                    </button>
                </div>
            </div>

            <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8, marginBottom: 12 }}>
                <label className="sr-only" htmlFor={`grouping-${widget.id}`}>
                    Time grouping
                </label>
                <select
                    id={`grouping-${widget.id}`}
                    className="form-select"
                    style={{ fontSize: 12.5, flex: '1 1 120px' }}
                    value={grouping}
                    onChange={(e) => setGrouping(e.target.value as TimeFilter)}
                >
                    {TIME_FILTERS.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </select>

                <label className="sr-only" htmlFor={`from-${widget.id}`}>
                    From date
                </label>
                <input
                    id={`from-${widget.id}`}
                    type="date"
                    className="form-input mono"
                    style={{ fontSize: 12, flex: '1 1 120px' }}
                    value={from}
                    max={to || undefined}
                    onChange={(e) => setFrom(e.target.value)}
                />

                <label className="sr-only" htmlFor={`to-${widget.id}`}>
                    To date
                </label>
                <input
                    id={`to-${widget.id}`}
                    type="date"
                    className="form-input mono"
                    style={{ fontSize: 12, flex: '1 1 120px' }}
                    value={to}
                    min={from || undefined}
                    onChange={(e) => setTo(e.target.value)}
                />

                {(from || to) && (
                    <button
                        type="button"
                        className="toolbar-btn"
                        onClick={() => {
                            setFrom('');
                            setTo('');
                        }}
                    >
                        Clear dates
                    </button>
                )}
            </div>

            {loading && <Skeleton className="h-[240px] w-full" />}

            {!loading && error && (
                <div
                    style={{
                        height: 240,
                        display: 'flex',
                        flexDirection: 'column',
                        alignItems: 'center',
                        justifyContent: 'center',
                        gap: 12,
                        textAlign: 'center',
                    }}
                >
                    <p style={{ fontSize: 12.5, color: 'var(--muted)' }}>
                        This widget&rsquo;s data couldn&rsquo;t be loaded.
                    </p>
                    <button type="button" className="btn-secondary" onClick={reload}>
                        <RefreshCw aria-hidden /> Retry
                    </button>
                </div>
            )}

            {!loading && !error && data && isChartEmpty(data) && (
                <EmptyPanel
                    inset
                    icon={ChartColumnBig}
                    title="No data yet"
                    description="Enter records against this source and the chart fills in on its own."
                />
            )}

            {!loading && !error && data && !isChartEmpty(data) && (
                // KPI stays compact and a table sizes to its rows; line/bar/pie are pinned to a
                // fixed, clipped box so an ApexCharts re-render can never inflate the card height
                // (which otherwise leaves dead scroll space on the analytics page).
                data.type === 'line' || data.type === 'bar' || data.type === 'pie' ? (
                    <div className="h-[280px] w-full overflow-hidden">
                        <ChartRenderer data={data} height="100%" />
                    </div>
                ) : (
                    <ChartRenderer data={data} />
                )
            )}
        </div>
    );
}
