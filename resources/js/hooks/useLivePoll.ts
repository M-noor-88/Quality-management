import { router } from '@inertiajs/react';
import { useEffect } from 'react';

/**
 * Keeps a page's data "live" without WebSockets (Anchor §10, decision C5): on an interval it does an
 * Inertia **partial reload** of just the named props (`router.reload({ only })`) — no full navigation,
 * no layout jump. It **pauses when the tab is hidden** (`visibilitychange`) so a backgrounded tab
 * costs nothing, and refreshes immediately on becoming visible again. Pass a *stable* `only` array
 * (e.g. a module constant) so the effect doesn't re-subscribe each render.
 */
export function useLivePoll(only: string[], intervalMs = 30000): void {
    useEffect(() => {
        if (only.length === 0 || intervalMs <= 0) {
            return;
        }

        let timer: ReturnType<typeof setInterval> | null = null;

        const stop = (): void => {
            if (timer !== null) {
                clearInterval(timer);
                timer = null;
            }
        };

        const start = (): void => {
            if (timer === null) {
                timer = setInterval(() => router.reload({ only }), intervalMs);
            }
        };

        const onVisibility = (): void => {
            if (document.visibilityState === 'visible') {
                router.reload({ only }); // catch up on what changed while hidden
                start();
            } else {
                stop();
            }
        };

        document.addEventListener('visibilitychange', onVisibility);
        if (document.visibilityState === 'visible') {
            start();
        }

        return () => {
            document.removeEventListener('visibilitychange', onVisibility);
            stop();
        };
    }, [only, intervalMs]);
}
