import { useEffect, useRef, useState } from 'react';

import { applyPalette, currentPalette, paletteLabel, PALETTES } from '@/lib/palettes';

/** `.theme-dropdown` width in design-system.css §18, plus the gap kept from the viewport edge. */
const PANEL_WIDTH = 320;
const VIEWPORT_MARGIN = 12;

type Alignment = 'start' | 'end';

/**
 * Which edge of the trigger to anchor the panel to.
 *
 * `end` is the design's default and grows the panel toward the inline-start edge — right for
 * the app header, where the switcher sits at the end of the bar. On the standalone sign-in
 * topbar the switcher sits at the *start*, so the same anchor would push the panel off-screen.
 *
 * Exported for test: jsdom has no layout, so this stays a pure function of the geometry.
 */
export function panelAlignment(
    triggerLeft: number,
    triggerRight: number,
    viewportWidth: number,
    rtl: boolean,
): Alignment {
    // Anchored at inline-end, the panel grows toward inline-start — left in LTR, right in RTL.
    const roomTowardStart = rtl ? viewportWidth - triggerLeft : triggerRight;

    return roomTowardStart >= PANEL_WIDTH + VIEWPORT_MARGIN ? 'end' : 'start';
}

function measure(element: HTMLElement): Alignment {
    const rect = element.getBoundingClientRect();
    const rtl = getComputedStyle(element).direction === 'rtl';

    return panelAlignment(rect.left, rect.right, window.innerWidth, rtl);
}

/**
 * The identity control (design-system.css §18). Fifteen palettes; picking one rewrites
 * `<html data-palette>` and persists the choice.
 *
 * The mockups build the grid from `<div class="theme-cell">`, which is mouse-only —
 * these are real buttons so the switcher is keyboard-operable, with `qms-bridge.css`
 * stripping the UA button styling so they still look like the mockup's cells.
 */
export function ThemeSwitcher() {
    const [open, setOpen] = useState(false);
    // The inline script in app.blade.php stamped the attribute before React mounted,
    // so the initial value is already correct — no effect needed to sync it.
    const [palette, setPalette] = useState(currentPalette);
    const [align, setAlign] = useState<Alignment>('end');
    const root = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!open) {
            return;
        }

        function onPointerDown(event: MouseEvent) {
            if (!root.current?.contains(event.target as Node)) {
                setOpen(false);
            }
        }
        function onKeyDown(event: KeyboardEvent) {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        }
        // The switcher can sit anywhere on the bar, so re-check the fit if the window changes
        // size while the panel is open.
        function onResize() {
            if (root.current) {
                setAlign(measure(root.current));
            }
        }

        document.addEventListener('mousedown', onPointerDown);
        document.addEventListener('keydown', onKeyDown);
        window.addEventListener('resize', onResize);

        return () => {
            document.removeEventListener('mousedown', onPointerDown);
            document.removeEventListener('keydown', onKeyDown);
            window.removeEventListener('resize', onResize);
        };
    }, [open]);

    function toggle() {
        // Measure at the moment of opening — that is when the geometry matters, and it keeps
        // this out of a layout effect.
        if (!open && root.current) {
            setAlign(measure(root.current));
        }
        setOpen((value) => !value);
    }

    function choose(key: string) {
        applyPalette(key);
        setPalette(key);
        setOpen(false);
    }

    return (
        <div className="theme-selector" ref={root}>
            <button
                type="button"
                className="theme-btn"
                onClick={toggle}
                aria-haspopup="true"
                aria-expanded={open}
                aria-label="Change interface colours"
            >
                <span className="theme-preview" aria-hidden />
                <span>{paletteLabel(palette)}</span>
            </button>

            <div className={`theme-dropdown align-${align}${open ? ' open' : ''}`}>
                <div className="theme-grid">
                    {PALETTES.map((option) => (
                        <button
                            key={option.key}
                            type="button"
                            className={`theme-cell${option.key === palette ? ' active' : ''}`}
                            onClick={() => choose(option.key)}
                            aria-pressed={option.key === palette}
                        >
                            <span className={`theme-swatch ${option.key}`} aria-hidden />
                            <span className="theme-cell-label">{option.label}</span>
                        </button>
                    ))}
                </div>
            </div>
        </div>
    );
}
