import { useState } from 'react';

export interface Pagination<T> {
    /** The slice to render. */
    visible: T[];
    /** 1-based, already clamped to the available range. */
    page: number;
    pageCount: number;
    /** 1-based index of the first visible item — for "Showing 4–6 of 23". */
    from: number;
    to: number;
    total: number;
    /** False when everything fits on one page, so the caller can omit the controls entirely. */
    paginated: boolean;
    goTo: (page: number) => void;
    next: () => void;
    previous: () => void;
}

/**
 * Client-side pagination over a list that is already loaded.
 *
 * Every Console index returns its whole scope in one payload, so this is presentation only — no
 * request per page. It exists because a dashboard panel has a budget: five client rows or three
 * consultants is what fits before the panel stops being a summary and starts being the page it
 * links to.
 *
 * The page number is **clamped on read rather than corrected in an effect**. The dashboard polls
 * every 30 seconds, so the list can shrink underneath a reader sitting on the last page; clamping
 * here means that renders as the new last page instead of a blank panel, with no extra render pass
 * and no state write during one.
 */
export function usePagination<T>(items: T[], pageSize: number): Pagination<T> {
    const [requested, setRequested] = useState(1);

    const pageCount = Math.max(1, Math.ceil(items.length / pageSize));
    const page = Math.min(Math.max(1, requested), pageCount);

    const start = (page - 1) * pageSize;
    const visible = items.slice(start, start + pageSize);

    return {
        visible,
        page,
        pageCount,
        from: items.length === 0 ? 0 : start + 1,
        to: start + visible.length,
        total: items.length,
        paginated: items.length > pageSize,
        goTo: (next: number) => setRequested(Math.min(Math.max(1, next), pageCount)),
        next: () => setRequested(Math.min(page + 1, pageCount)),
        previous: () => setRequested(Math.max(page - 1, 1)),
    };
}
