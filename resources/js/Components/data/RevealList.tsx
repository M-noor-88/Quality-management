import { ChevronDown, ChevronUp } from 'lucide-react';
import { useState, type CSSProperties, type ReactNode } from 'react';

interface RevealListProps<T> {
    items: T[];
    /** How many to show before the reader asks for the rest. */
    initial?: number;
    /** Height the expanded list scrolls within, in px. */
    maxHeight?: number;
    /** Plural noun for the button — "Show all 12 recommendations". */
    noun: string;
    /** Accessible name for the scroll region once expanded. */
    regionLabel: string;
    /** Render one item. **Must return a keyed element** — this renders a list. */
    children: (item: T, index: number) => ReactNode;
}

/**
 * A list that opens the newest few and reveals the rest **in place**: past the initial slice it
 * becomes a bounded scroll region rather than growing the page, so a long feed never pushes the
 * rest of the column out of view.
 *
 * The expanded region is a real focusable `region`, because a scroll container a keyboard user
 * cannot reach is a scroll container they cannot read. Below the threshold there is no button and
 * no scroller — a short list stays a plain list.
 */
export function RevealList<T>({
    items,
    initial = 5,
    maxHeight = 420,
    noun,
    regionLabel,
    children,
}: RevealListProps<T>) {
    const [expanded, setExpanded] = useState(false);

    const hidden = items.length - initial;
    const shown = expanded ? items : items.slice(0, initial);
    const rendered = shown.map((item, index) => children(item, index));

    // Stay expanded if the list shrinks under the threshold (a filter narrowed it), but drop the
    // scroller — a region that cannot overflow is a focus stop with nothing to scroll.
    const scrolls = expanded && hidden > 0;

    return (
        <>
            {scrolls ? (
                <div
                    className="reveal-scroll"
                    style={{ '--reveal-max': `${maxHeight}px` } as CSSProperties}
                    role="region"
                    aria-label={regionLabel}
                    tabIndex={0}
                >
                    {rendered}
                </div>
            ) : (
                rendered
            )}

            {hidden > 0 && (
                <div className="reveal-foot">
                    <button
                        type="button"
                        className="btn-secondary"
                        aria-expanded={expanded}
                        onClick={() => setExpanded((open) => !open)}
                    >
                        {expanded ? (
                            <>
                                <ChevronUp aria-hidden /> Show fewer
                            </>
                        ) : (
                            <>
                                <ChevronDown aria-hidden /> Show all {items.length} {noun}
                            </>
                        )}
                    </button>
                </div>
            )}
        </>
    );
}
