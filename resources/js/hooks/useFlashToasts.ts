import { useEffect, useRef } from 'react';
import { toast } from 'sonner';

import type { SharedProps } from '@/types';

/**
 * Surfaces server flash messages as toasts (Sprint 19) — the single, shared success/error channel for
 * the whole app. Each message fires **once**: a ref remembers the last success string so a re-render
 * (or a live-poll partial reload that re-sends the same flash) doesn't re-toast it. Used by both the
 * tenant `AppLayout` and the `PlatformLayout`, so flash handling is identical everywhere (this closed
 * a gap where tenant flash messages were never shown). `temporaryPassword` is intentionally *not*
 * toasted — pages render it inline once.
 */
export function useFlashToasts(flash: SharedProps['flash']): void {
    const lastSuccess = useRef<string | null>(null);
    const lastError = useRef<string | null>(null);

    useEffect(() => {
        if (flash.success && flash.success !== lastSuccess.current) {
            lastSuccess.current = flash.success;
            toast.success(flash.success);
        }
        if (flash.error && flash.error !== lastError.current) {
            lastError.current = flash.error;
            toast.error(flash.error);
        }
    }, [flash.success, flash.error]);
}
