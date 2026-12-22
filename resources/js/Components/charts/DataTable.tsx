import { Paperclip } from 'lucide-react';

import { formatChartValue } from '@/lib/chart';
import { cn } from '@/lib/utils';
import type { OutputType, TableCell, TableLink } from '@/types';

interface ChartDataTableProps {
    columns: string[];
    rows: TableCell[][];
    format: OutputType;
    /** Optional per-column output format (e.g. a Share column as `percentage`); defaults to `format`. */
    columnFormats?: OutputType[];
}

/** A link cell (a file/evidence download) rather than a plain scalar. */
function isTableLink(cell: TableCell): cell is TableLink {
    return typeof cell === 'object' && cell !== null && 'href' in cell;
}

/**
 * A table chart (Design §11.6). The first column is the row label. Each remaining column is detected
 * as numeric or categorical from its cells: numeric columns format per the output type (a per-column
 * `columnFormats` overrides it, so a Share column reads "40%" beside a plain Count), right-aligned
 * with tabular-nums; categorical (string) columns render their text; link cells (file/evidence
 * downloads, Feature B) render as an anchor. Cells carry real horizontal padding so adjacent columns
 * never run together, with a subtle header band and row hover for a modern, scannable look.
 */
export function ChartDataTable({ columns, rows, format, columnFormats }: ChartDataTableProps) {
    // A column is numeric when it has at least one number and no string/link cells (nulls allowed).
    const numericColumn = columns.map(
        (_, index) =>
            index > 0 &&
            rows.some((row) => typeof row[index] === 'number') &&
            rows.every((row) => row[index] === null || typeof row[index] === 'number'),
    );

    return (
        <div className="overflow-x-auto">
            <table className="w-full border-collapse text-sm">
                <thead>
                    <tr className="border-b border-border">
                        {columns.map((column, index) => (
                            <th
                                key={column}
                                className={cn(
                                    'whitespace-nowrap px-3 py-2 text-[11px] font-medium uppercase tracking-wide text-muted-foreground',
                                    numericColumn[index] ? 'text-right' : 'text-left',
                                    index === 0 && 'pl-1',
                                )}
                            >
                                {column}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row, rowIndex) => (
                        <tr
                            key={rowIndex}
                            className="border-b border-border/60 transition-colors last:border-0 hover:bg-accent/40"
                        >
                            {row.map((cell, cellIndex) => (
                                <td
                                    key={cellIndex}
                                    className={cn(
                                        'whitespace-nowrap px-3 py-2.5',
                                        cellIndex === 0 && 'pl-1 font-medium text-foreground',
                                        numericColumn[cellIndex]
                                            ? 'text-right font-mono tabular-nums text-foreground'
                                            : 'text-foreground',
                                    )}
                                >
                                    {isTableLink(cell) ? (
                                        <a
                                            href={cell.href}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="inline-flex max-w-[16rem] items-center gap-1.5 font-medium text-primary underline-offset-2 hover:underline"
                                        >
                                            <Paperclip className="size-3.5 shrink-0" aria-hidden />
                                            <span className="truncate">{cell.label}</span>
                                        </a>
                                    ) : numericColumn[cellIndex] ? (
                                        formatChartValue(
                                            typeof cell === 'number' ? cell : null,
                                            columnFormats?.[cellIndex] ?? format,
                                        )
                                    ) : (
                                        String(cell ?? '—')
                                    )}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
