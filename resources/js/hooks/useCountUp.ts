import { useEffect, useRef, useState } from 'react';

import { useReducedMotion } from '@/hooks/useReducedMotion';

/** easeOutCubic — fast then settling, so the number "arrives" rather than crawling. */
function easeOutCubic(t: number): number {
    return 1 - Math.pow(1 - t, 3);
}

/**
 * Animates a number from its previous value to `value` with a short eased tween (Sprint 19) — a
 * KPI count-up on first paint (0 → value) and a gentle tween whenever a **live poll** bumps the
 * figure, so a changing count reads as alive without a spinner. **Respects reduced motion**: returns
 * the final value immediately, no animation, no work. The tween only runs when the value actually
 * changes, so a poll that returns identical numbers never re-animates.
 */
export function useCountUp(value: number, durationMs = 600): number {
    const reduced = useReducedMotion();
    const [display, setDisplay] = useState(0);
    const fromRef = useRef(0);
    const frameRef = useRef(0);

    useEffect(() => {
        // Reduced motion (or no rAF, e.g. tests): no animation — the hook returns `value` directly.
        if (reduced || typeof requestAnimationFrame !== 'function') {
            fromRef.current = value;

            return;
        }

        const from = fromRef.current;
        if (from === value) {
            return;
        }

        let startTs: number | null = null;
        const step = (ts: number): void => {
            startTs ??= ts;
            const progress = Math.min(1, (ts - startTs) / durationMs);
            setDisplay(from + (value - from) * easeOutCubic(progress));

            if (progress < 1) {
                frameRef.current = requestAnimationFrame(step);
            } else {
                fromRef.current = value;
            }
        };

        frameRef.current = requestAnimationFrame(step);

        return () => cancelAnimationFrame(frameRef.current);
    }, [value, durationMs, reduced]);

    return reduced ? value : display;
}
