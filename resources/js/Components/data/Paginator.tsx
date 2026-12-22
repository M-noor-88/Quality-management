import { ChevronLeft, ChevronRight } from 'lucide-react';
import type { ReactNode } from 'react';

import type { Pagination } from '@/hooks/usePagination';

interface PaginatorProps {
    /** The pagination state from `usePagination`. */
    page: Pagination<unknown>;
    /** Singular noun for the range line — pluralised with `s` unless `nounPlural` is given. */
    noun: string;
    nounPlural?: string;
    /** An optional link to the page that lists everything, shown alongside the controls. */
    action?: ReactNode;
}

/**
 * The footer bar under a paginated panel: what you are looking at, and how to move.
 *
 * It always states the **range against the total** — "Showing 1–5 of 23" — rather than a bare page
 * number. On a dashboard the reader needs to know a panel is a window onto something larger; a lone
 * "1 / 5" makes them count. It renders nothing when everything fits, so a small portfolio never
 * carries controls it has no use for.
 */
export function Paginator({ page, noun, nounPlural, action }: PaginatorProps) {
    if (!page.paginated) {
        return action === undefined ? null : <div className="pager">{action}</div>;
    }

    const label = page.total === 1 ? noun : (nounPlural ?? `${noun}s`);

    return (
        <div className="pager">
            <span className="pg-range">
                Showing{' '}
                <b>
                    {page.from}–{page.to}
                </b>{' '}
                of <b>{page.total}</b> {label}
            </span>

            <div className="pg-side">
                {action}
                <div className="pg-controls">
                    <button
                        type="button"
                        className="pg-btn"
                        onClick={page.previous}
                        disabled={page.page === 1}
                        aria-label="Previous page"
                    >
                        <ChevronLeft aria-hidden />
                    </button>
                    {/* Announced politely so a screen-reader user moving pages hears where they
                        landed without the whole panel being re-read. */}
                    <span className="pg-page" aria-live="polite">
                        {page.page} / {page.pageCount}
                    </span>
                    <button
                        type="button"
                        className="pg-btn"
                        onClick={page.next}
                        disabled={page.page === page.pageCount}
                        aria-label="Next page"
                    >
                        <ChevronRight aria-hidden />
                    </button>
                </div>
            </div>
        </div>
    );
}
