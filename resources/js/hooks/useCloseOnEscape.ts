import { useEffect } from 'react';

/**
 * Close a transient overlay (the mobile nav drawer) on Escape. Registered only while the
 * overlay is open, so it never competes with a dialog's own Escape handling.
 */
export function useCloseOnEscape(active: boolean, onClose: () => void): void {
    useEffect(() => {
        if (!active) {
            return;
        }

        function onKeyDown(event: KeyboardEvent) {
            if (event.key === 'Escape') {
                onClose();
            }
        }

        document.addEventListener('keydown', onKeyDown);

        return () => document.removeEventListener('keydown', onKeyDown);
    }, [active, onClose]);
}
