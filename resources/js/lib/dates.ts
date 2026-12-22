/**
 * Date formatting for the design system's `.mono` / `.num` data cells.
 *
 * Every helper takes the ISO-8601 strings the Laravel payloads emit (`toIso8601String()`),
 * tolerates `null`, and renders an em dash rather than "Invalid Date" — a missing timestamp
 * is a normal state on a freshly onboarded org, not an error.
 */

const EM_DASH = '—';

/** A date-only payload (`toDateString()` server-side), already in the display format. */
const DATE_ONLY = /^\d{4}-\d{2}-\d{2}$/;

function parse(iso: string | null | undefined): Date | null {
    if (iso === null || iso === undefined || iso === '') {
        return null;
    }
    const date = new Date(iso);

    return Number.isNaN(date.getTime()) ? null : date;
}

function pad(value: number): string {
    return String(value).padStart(2, '0');
}

/**
 * `2026-08-16` — sortable, unambiguous, and what the mockups show in table cells.
 * Rendered in the reader's own timezone, like every other timestamp on the page.
 */
export function formatDate(iso: string | null | undefined): string {
    // A due date or a reporting period is a calendar date, not an instant. `new Date('2026-08-01')`
    // parses as UTC midnight, so reading it back with local getters lands on 31 July for any
    // reader west of Greenwich. Pass it straight through — it is already the format we print.
    if (typeof iso === 'string' && DATE_ONLY.test(iso)) {
        return iso;
    }

    const date = parse(iso);
    if (date === null) {
        return EM_DASH;
    }

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

/** `2026-08-16 14:05` — for timelines and "last refreshed" lines. */
export function formatDateTime(iso: string | null | undefined): string {
    const date = parse(iso);
    if (date === null) {
        return EM_DASH;
    }

    return `${formatDate(iso)} ${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

/** Today, in the same shape as `formatDate` — for "as of" lines with no server timestamp. */
export function today(): string {
    return formatDate(new Date().toISOString());
}

const MINUTE = 60_000;
const HOUR = 60 * MINUTE;
const DAY = 24 * HOUR;

/**
 * `just now` · `14m ago` · `3h ago` · `6d ago` · `2026-06-14` — for streams and "last seen"
 * columns, where *how long ago* is the question and the exact instant is not.
 *
 * Past a month the relative form stops helping ("47d ago" is not a thought anyone has), so it
 * falls back to the absolute date. Always pair it with the full timestamp in a `title` —
 * `formatDateTime` — so the precise value is one hover away.
 */
export function formatRelative(iso: string | null | undefined): string {
    const date = parse(iso);
    if (date === null) {
        return EM_DASH;
    }

    const elapsed = Date.now() - date.getTime();

    // A clock skew between server and reader can put a just-written row slightly in the future.
    // "in 3 seconds" would be nonsense on an activity feed; "just now" is honest.
    if (elapsed < MINUTE) {
        return 'just now';
    }
    if (elapsed < HOUR) {
        return `${Math.floor(elapsed / MINUTE)}m ago`;
    }
    if (elapsed < DAY) {
        return `${Math.floor(elapsed / HOUR)}h ago`;
    }
    if (elapsed < 30 * DAY) {
        return `${Math.floor(elapsed / DAY)}d ago`;
    }

    return formatDate(iso);
}
