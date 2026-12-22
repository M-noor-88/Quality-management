import { X } from 'lucide-react';
import { useEffect, useId, useRef, type ReactNode } from 'react';

import { useCloseOnEscape } from '@/hooks/useCloseOnEscape';

interface SlidePanelProps {
    open: boolean;
    onClose: () => void;
    /** The panel's heading — also its accessible name. */
    title: ReactNode;
    /** One line of context under the heading (`.panel-section-sub` styling). */
    subtitle?: ReactNode;
    /** A `.sq-ic` chip (or anything) shown before the heading. */
    icon?: ReactNode;
    /** Actions pinned to the bottom bar. Omit for a read-only panel. */
    footer?: ReactNode;
    children: ReactNode;
}

/**
 * The design system's slide-over (design-system.css §13) — a detail surface that opens over the
 * page from the inline-end edge without navigating away.
 *
 * It stays mounted so it can animate in and out, which means a *closed* panel is still in the
 * DOM: `inert` takes it out of the tab order and the accessibility tree entirely, rather than
 * leaving invisible controls reachable by keyboard the way the mockup's markup does.
 */
export function SlidePanel({ open, onClose, title, subtitle, icon, footer, children }: SlidePanelProps) {
    const titleId = useId();
    const closeButton = useRef<HTMLButtonElement>(null);

    useCloseOnEscape(open, onClose);

    useEffect(() => {
        if (!open) {
            return;
        }

        closeButton.current?.focus();
        const previous = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        return () => {
            document.body.style.overflow = previous;
        };
    }, [open]);

    return (
        <>
            <div
                className={`panel-backdrop${open ? ' open' : ''}`}
                onClick={onClose}
                aria-hidden
            />
            <aside
                className={`slide-panel${open ? ' open' : ''}`}
                role="dialog"
                aria-modal="true"
                aria-labelledby={titleId}
                inert={!open}
            >
                <div className="panel-header">
                    <div className="panel-header-left">
                        {icon}
                        <div style={{ minWidth: 0 }}>
                            <div className="panel-section-title" id={titleId} style={{ marginBottom: 0 }}>
                                {title}
                            </div>
                            {subtitle !== undefined && (
                                <div className="panel-section-sub" style={{ marginBottom: 0 }}>
                                    {subtitle}
                                </div>
                            )}
                        </div>
                    </div>
                    <div className="panel-header-actions">
                        <button
                            type="button"
                            ref={closeButton}
                            className="icon-btn"
                            onClick={onClose}
                            aria-label="Close panel"
                        >
                            <X aria-hidden />
                        </button>
                    </div>
                </div>

                <div className="panel-body-wrap">{children}</div>

                {footer !== undefined && <div className="panel-footer">{footer}</div>}
            </aside>
        </>
    );
}
