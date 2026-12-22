import { Search, SlidersHorizontal } from 'lucide-react';
import type { ReactNode } from 'react';

export interface ToolbarSearch {
    value: string;
    onChange: (value: string) => void;
    /** Name what is actually being filtered — "Search by name or subdomain…". */
    placeholder: string;
}

interface FilterToolbarProps {
    search: ToolbarSearch;
    filtersOpen: boolean;
    onToggleFilters: () => void;
    /** How many filters are narrowing the list right now — shown as a count pill on the toggle. */
    activeFilterCount?: number;
    /** Extra `.toolbar-btn`s (sort, export) placed after the filter toggle. */
    children?: ReactNode;
}

/**
 * The archetype-B toolbar (design-system.css §`.filter-toolbar`): a search box, a filter
 * toggle that reports how many filters are on, and room for a couple of extra actions.
 *
 * Searching and filtering are **client-side over the rows already loaded**. That is a
 * deliberate boundary: server-side pagination touches controllers, shapers and tests, so it
 * is separate, approved work rather than something a redesign grows quietly.
 */
export function FilterToolbar({
    search,
    filtersOpen,
    onToggleFilters,
    activeFilterCount = 0,
    children,
}: FilterToolbarProps) {
    return (
        <div className="filter-toolbar">
            <div className="search-box">
                <Search aria-hidden />
                <input
                    type="search"
                    value={search.value}
                    placeholder={search.placeholder}
                    aria-label={search.placeholder}
                    onChange={(event) => search.onChange(event.target.value)}
                />
            </div>

            <button
                type="button"
                className={`toolbar-btn${filtersOpen || activeFilterCount > 0 ? ' on' : ''}`}
                onClick={onToggleFilters}
                aria-expanded={filtersOpen}
            >
                <SlidersHorizontal aria-hidden />
                Filter
                {activeFilterCount > 0 && <span className="toolbar-btn-count">{activeFilterCount}</span>}
            </button>

            {children}
        </div>
    );
}
