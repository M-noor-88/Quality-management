import { X } from 'lucide-react';
import { useEffect, useId, useRef, type ReactNode } from 'react';

import { useCloseOnEscape } from '@/hooks/useCloseOnEscape';

interface ModalProps {
    open: boolean;
    onClose: () => void;
    /** The dialog's heading — also its accessible name. */
    title: ReactNode;
    /** Actions pinned to the bottom bar. Omit for a read-only modal. */
    footer?: ReactNode;
    children: ReactNode;
}

const FOCUSABLE =
    'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

/**
 * The design system's centred dialog (design-system.css §12) — `.modal-backdrop` > `.modal`.
 *
 * Like `SlidePanel`, it stays mounted so it can animate both ways, which means a *closed* modal is
 * still in the DOM: `inert` takes it out of the tab order and the accessibility tree entirely.
 *
 * Everything an open dialog owns — dismiss-on-backdrop, the Tab trap, the scroll lock, the initial
 * focus — is wired as real DOM listeners in one effect rather than JSX handlers. That keeps the
 * backdrop a plain element (it is decoration; Escape and the close button are the accessible ways
 * out) and lets the trap catch focus that has already escaped the dialog, which a `keydown` on the
 * panel itself cannot.
 */
export function Modal({ open, onClose, title, footer, children }: ModalProps) {
    const titleId = useId();
    const backdrop = useRef<HTMLDivElement>(null);
    const dialog = useRef<HTMLDivElement>(null);

    // Read through a ref so the effect below depends only on `open`. A caller passing an inline
    // arrow for `onClose` would otherwise re-run it every render — which would drag focus back to
    // the first field mid-typing, not just re-arm the listeners.
    const close = useRef(onClose);
    useEffect(() => {
        close.current = onClose;
    }, [onClose]);

    useCloseOnEscape(open, onClose);

    useEffect(() => {
        const backdropElement = backdrop.current;
        const dialogElement = dialog.current;
        if (!open || backdropElement === null || dialogElement === null) {
            return;
        }

        // Land on the first control in the body — the close button is a way out, not a start.
        const body = dialogElement.querySelector('.modal-body');
        const first =
            body?.querySelector<HTMLElement>(FOCUSABLE) ?? dialogElement.querySelector<HTMLElement>(FOCUSABLE);
        first?.focus();

        function onBackdropClick(event: MouseEvent) {
            if (event.target === backdropElement) {
                close.current();
            }
        }

        function onKeyDown(event: KeyboardEvent) {
            if (event.key !== 'Tab' || dialogElement === null) {
                return;
            }

            const stops = [...dialogElement.querySelectorAll<HTMLElement>(FOCUSABLE)];
            if (stops.length === 0) {
                return;
            }

            const edge = event.shiftKey ? stops[0] : stops[stops.length - 1];
            const inside = dialogElement.contains(document.activeElement);

            if (!inside || document.activeElement === edge) {
                event.preventDefault();
                (event.shiftKey ? stops[stops.length - 1] : stops[0]).focus();
            }
        }

        backdropElement.addEventListener('click', onBackdropClick);
        document.addEventListener('keydown', onKeyDown);

        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        return () => {
            backdropElement.removeEventListener('click', onBackdropClick);
            document.removeEventListener('keydown', onKeyDown);
            document.body.style.overflow = previousOverflow;
        };
    }, [open]);

    return (
        <div className={`modal-backdrop${open ? ' open' : ''}`} ref={backdrop} inert={!open}>
            <div className="modal" role="dialog" aria-modal="true" aria-labelledby={titleId} ref={dialog}>
                <div className="modal-header">
                    <div className="modal-title" id={titleId}>
                        {title}
                    </div>
                    <button type="button" className="modal-close" onClick={onClose} aria-label="Close dialog">
                        <X aria-hidden />
                    </button>
                </div>

                <div className="modal-body">{children}</div>

                {footer !== undefined && <div className="modal-footer">{footer}</div>}
            </div>
        </div>
    );
}
