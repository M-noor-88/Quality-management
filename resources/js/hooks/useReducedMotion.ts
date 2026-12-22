import { useEffect, useState } from 'react';

const QUERY = '(prefers-reduced-motion: reduce)';

function matches(): boolean {
    return (
        typeof window !== 'undefined' &&
        typeof window.matchMedia === 'function' &&
        window.matchMedia(QUERY).matches
    );
}

/**
 * Tracks the user's `prefers-reduced-motion` setting (Design §8.3, §13) and reacts to live changes.
 * JS-side companion to the CSS guard in `app.css`: components use it to *skip* JS-driven motion
 * entirely (e.g. KPI count-up renders its final value at once instead of animating). SSR/test-safe —
 * returns `false` when `matchMedia` is unavailable.
 */
export function useReducedMotion(): boolean {
    const [reduced, setReduced] = useState<boolean>(matches);

    useEffect(() => {
        if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
            return;
        }

        const mql = window.matchMedia(QUERY);
        const onChange = (): void => setReduced(mql.matches);

        onChange(); // sync in case it changed between first render and effect
        mql.addEventListener('change', onChange);

        return () => mql.removeEventListener('change', onChange);
    }, []);

    return reduced;
}
