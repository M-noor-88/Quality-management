import type { ReactNode } from 'react';

interface TableShellProps {
    /** How many rows the table is currently showing (after search and filters). */
    count: number;
    /** Singular noun for the count line — pluralised with `s` unless `nounPlural` is given. */
    noun: string;
    nounPlural?: string;
    /** Optional controls pinned to the end of the head bar. */
    actions?: ReactNode;
    /** The `<table className="data-table">`, or an empty state. */
    children: ReactNode;
}

/**
 * The archetype-B table frame: a rounded shell, a head bar carrying the row count, and the
 * horizontal scroller every table needs so a wide row never clips.
 *
 * The count is of *loaded, filtered* rows — the backend returns every row in scope, so it is
 * also the total. When pagination lands, its controls belong at the end of this head bar.
 */
export function TableShell({ count, noun, nounPlural, actions, children }: TableShellProps) {
    const label = count === 1 ? noun : (nounPlural ?? `${noun}s`);

    return (
        <div className="table-shell">
            <div className="table-head-bar">
                <div className="table-head-count">
                    <strong>{count}</strong> {label}
                </div>
                {actions}
            </div>
            <div className="table-scroll">{children}</div>
        </div>
    );
}
