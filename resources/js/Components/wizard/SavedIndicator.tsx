import { router } from '@inertiajs/react';
import { Check, Loader2 } from 'lucide-react';
import { useEffect, useState } from 'react';

type SaveState = 'idle' | 'saving' | 'saved';

/**
 * The wizard's "Saved" indicator. Every step persists incrementally (D5) — each module mutation
 * and the step-progress save are Inertia visits — so it simply reflects the router lifecycle:
 * "Saving…" while a request is in flight, "Saved" once it settles. Reassures the admin that
 * progress is kept as they go (no atomic "Generate" at the end).
 */
export function SavedIndicator() {
    const [state, setState] = useState<SaveState>('idle');

    useEffect(() => {
        const offStart = router.on('start', () => setState('saving'));
        const offFinish = router.on('finish', () => setState('saved'));

        return () => {
            offStart();
            offFinish();
        };
    }, []);

    if (state === 'idle') {
        return null;
    }

    return (
        <span
            className="inline-flex items-center gap-1.5 text-xs text-muted-foreground"
            role="status"
            aria-live="polite"
        >
            {state === 'saving' ? (
                <>
                    <Loader2 className="size-3.5 animate-spin" aria-hidden />
                    Saving…
                </>
            ) : (
                <>
                    <Check className="size-3.5 text-success" aria-hidden />
                    Saved
                </>
            )}
        </span>
    );
}
