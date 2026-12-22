import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, FileBarChart } from 'lucide-react';
import { useState } from 'react';

import { ExportMenu } from '@/Components/reports/ExportMenu';
import { ReportFilterBar } from '@/Components/reports/ReportFilterBar';
import { EmptyState } from '@/Components/app-shell/EmptyState';
import { PageHeader } from '@/Components/app-shell/PageHeader';
import { Card } from '@/Components/ui/card';
import { Skeleton } from '@/Components/ui/skeleton';
import { AppLayout } from '@/Layouts/AppLayout';
import { cn } from '@/lib/utils';
import type { ReportCell, ReportFilterOptions, ReportFilters, ReportMeta } from '@/types';

interface ReportShowProps {
    report: ReportMeta;
    columns: string[];
    rows: ReportCell[][];
    filters: ReportFilters;
    filterOptions: ReportFilterOptions;
}

/** A column is numeric when every cell is a number or null (and at least one is a number). */
function numericColumns(columns: string[], rows: ReportCell[][]): boolean[] {
    return columns.map(
        (_, index) =>
            rows.some((row) => typeof row[index] === 'number') &&
            rows.every((row) => row[index] === null || typeof row[index] === 'number'),
    );
}

/**
 * A single register (Sprint 18): the filter bar, the result table, and the Export ▾ menu. The table
 * is server-rendered (department-scoped); filtering is an Inertia GET that swaps the rows in place.
 * Four states: loading (while re-querying), empty (no matching rows), error (a flash), and data.
 */
export default function ReportShow({
    report,
    columns,
    rows,
    filters,
    filterOptions,
}: ReportShowProps) {
    const [loading, setLoading] = useState(false);
    const numeric = numericColumns(columns, rows);

    return (
        <AppLayout
            breadcrumbs={[{ label: 'Reports', href: '/reports' }, { label: report.title }]}
        >
            <Head title={`${report.title} · Reports`} />

            <PageHeader
                title={report.title}
                description={report.description}
                actions={
                    <div className="flex items-center gap-2">
                        <Link
                            href="/reports"
                            className="inline-flex h-8 items-center gap-1 rounded-md px-2 text-sm font-medium text-muted-foreground hover:text-foreground"
                        >
                            <ArrowLeft className="size-4" aria-hidden />
                            All reports
                        </Link>
                        <ExportMenu reportKey={report.key} filters={filters} disabled={rows.length === 0} />
                    </div>
                }
            />

            <ReportFilterBar
                reportKey={report.key}
                options={filterOptions}
                filters={filters}
                onApplyStart={() => setLoading(true)}
                onApplyFinish={() => setLoading(false)}
            />

            {loading ? (
                <Card className="space-y-3 p-4">
                    {Array.from({ length: 6 }).map((_, i) => (
                        <Skeleton key={i} className="h-8 w-full" />
                    ))}
                </Card>
            ) : rows.length === 0 ? (
                <EmptyState
                    icon={FileBarChart}
                    title="No records match"
                    description="Adjust the filters above — or this register has no data yet for your departments."
                />
            ) : (
                <Card className="overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="border-b border-border bg-muted/40 text-left text-xs uppercase tracking-wide text-muted-foreground">
                                <tr>
                                    {columns.map((column, index) => (
                                        <th
                                            key={column}
                                            className={cn(
                                                'px-4 py-3 font-medium',
                                                numeric[index] && 'text-right',
                                            )}
                                        >
                                            {column}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {rows.map((row, rowIndex) => (
                                    <tr key={rowIndex} className="hover:bg-accent/40">
                                        {row.map((cell, cellIndex) => (
                                            <td
                                                key={cellIndex}
                                                className={cn(
                                                    'px-4 py-3',
                                                    numeric[cellIndex]
                                                        ? 'text-right font-mono tabular-nums text-foreground'
                                                        : 'text-muted-foreground',
                                                )}
                                            >
                                                {cell === null || cell === '' ? (
                                                    <span className="text-muted-foreground">—</span>
                                                ) : (
                                                    cell
                                                )}
                                            </td>
                                        ))}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <div className="border-t border-border bg-muted/20 px-4 py-2 text-xs text-muted-foreground">
                        {rows.length} {rows.length === 1 ? 'row' : 'rows'}
                    </div>
                </Card>
            )}
        </AppLayout>
    );
}
