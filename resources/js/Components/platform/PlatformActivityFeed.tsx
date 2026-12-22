import { Link } from '@inertiajs/react';
import { ScrollText } from 'lucide-react';
import { useMemo } from 'react';

import { formatDateTime, formatRelative } from '@/lib/dates';
import { ACTION_TONE, ACTION_VERB, TENANTLESS_ACTIONS } from '@/lib/platform';
import type { PlatformActivityItem } from '@/types';

/**
 * Events the card shows. Counted **after** collapsing, so six always means six distinct things
 * happened — not six audit rows, four of which were the same click.
 */
const VISIBLE = 6;

interface FeedGroup {
    item: PlatformActivityItem;
    /** How many consecutive identical events this row stands for. */
    repeats: number;
}

/**
 * Collapse a run of identical events into one row.
 *
 * A consultant opening the same client four times in a week is four audit rows — correct for the
 * audit trail, useless in a feed eight rows deep, where it crowds out the suspension that happened
 * underneath it. Only **consecutive** identical events collapse, so the feed still reflects the real
 * order; the timestamp shown is the most recent of the run.
 */
function collapse(items: PlatformActivityItem[]): FeedGroup[] {
    const groups: FeedGroup[] = [];

    for (const item of items) {
        const previous = groups[groups.length - 1];
        const sameEvent =
            previous !== undefined &&
            previous.item.action === item.action &&
            previous.item.actor === item.actor &&
            previous.item.tenantSlug === item.tenantSlug;

        if (sameEvent) {
            previous.repeats += 1;
        } else {
            groups.push({ item, repeats: 1 });
        }
    }

    return groups;
}

/**
 * The last few things the team did, on the Console home.
 *
 * The full stream lives on the Activity page; this is the sample. Knowing that a colleague
 * suspended a client an hour ago is context you need *before* you read the numbers, not a report
 * you go and look up — and it is the one thing on the page that tells you the Console is being used
 * by other people.
 *
 * Consultant-scoped like everything else: a consultant sees actions on their assigned clients only.
 */
export function PlatformActivityFeed({ items }: { items: PlatformActivityItem[] }) {
    const groups = useMemo(() => collapse(items).slice(0, VISIBLE), [items]);

    return (
        <div className="card">
            <div className="card-header">
                <div className="card-title-block">
                    <div className="title">
                        <span className="title-ic" aria-hidden>
                            <ScrollText />
                        </span>
                        Recent activity
                    </div>
                </div>
                <Link href="/audit-log" className="type-tag">
                    View all
                </Link>
            </div>

            <div className="card-body">
                {groups.length === 0 ? (
                    <div className="cell-muted">Nothing has been recorded yet.</div>
                ) : (
                    <div className="feed">
                        {groups.map(({ item, repeats }) => (
                            <div className="feed-row" key={item.id}>
                                <span
                                    className={`feed-dot ${ACTION_TONE[item.action] ?? 'neutral'}`}
                                    aria-hidden
                                />

                                <span className="feed-body">
                                    <span className="fa">{item.actor ?? 'A staff member'}</span>{' '}
                                    {ACTION_VERB[item.action] ?? item.action.replace(/_/g, ' ')}
                                    {/* An account-scoped action names no client and its verb phrase
                                        is already complete. Falling through to the clause below
                                        would print "changed their Console password an organization",
                                        because a null tenant there means "an org since removed". */}
                                    {!TENANTLESS_ACTIONS.has(item.action) && (
                                        <>
                                            {' '}
                                            {/* `dir="auto"` isolates the name: client names are
                                                Arabic in production, and an un-isolated RTL run
                                                inside an English sentence reorders the words
                                                around it. */}
                                            {item.tenant === null ? (
                                                <span className="ft">an organization</span>
                                            ) : item.tenantSlug === null ? (
                                                <span className="ft" dir="auto">
                                                    {item.tenant}
                                                </span>
                                            ) : (
                                                <Link
                                                    className="ft"
                                                    dir="auto"
                                                    href={`/organizations/${item.tenantSlug}`}
                                                >
                                                    {item.tenant}
                                                </Link>
                                            )}
                                        </>
                                    )}
                                    {repeats > 1 && (
                                        <span
                                            className="feed-repeat"
                                            title={`${repeats} times in a row`}
                                        >
                                            ×{repeats}
                                        </span>
                                    )}
                                </span>

                                <span className="feed-time" title={formatDateTime(item.createdAt)}>
                                    {formatRelative(item.createdAt)}
                                </span>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </div>
    );
}
