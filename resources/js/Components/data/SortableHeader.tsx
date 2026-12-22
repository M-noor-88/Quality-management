import { ArrowDown, ArrowUp, ChevronsUpDown } from 'lucide-react';

export interface Sort<K extends string> {
    key: K;
    dir: 'asc' | 'desc';
}

interface SortableHeaderProps<K extends string> {
    label: string;
    sortKey: K;
    sort: Sort<K>;
    onSort: (key: K) => void;
    width?: number;
}

/**
 * A `.data-table` column header that sorts, announces its state, and can be reached with the
 * keyboard — the design's version is a `<th>` with a click handler, which is mouse-only and
 * silent to a screen reader. `qms-bridge.css` strips the UA button styling so it still looks
 * exactly like the mockup's header.
 *
 * Sorting is client-side over the rows already loaded; see `FilterToolbar` for why.
 */
export function SortableHeader<K extends string>({
    label,
    sortKey,
    sort,
    onSort,
    width,
}: SortableHeaderProps<K>) {
    const active = sort.key === sortKey;
    const Icon = active ? (sort.dir === 'asc' ? ArrowUp : ArrowDown) : ChevronsUpDown;

    return (
        <th
            className={`sortable${active ? ' sorted' : ''}`}
            style={width === undefined ? undefined : { width }}
            aria-sort={active ? (sort.dir === 'asc' ? 'ascending' : 'descending') : 'none'}
        >
            <button type="button" onClick={() => onSort(sortKey)}>
                {label}
                <Icon aria-hidden />
            </button>
        </th>
    );
}
