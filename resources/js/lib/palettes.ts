/**
 * The theme engine.
 *
 * A palette is nothing more than fourteen CSS custom properties redefined under a
 * `[data-palette="…"]` block in the stylesheet. Switching themes is therefore a single
 * attribute write on <html> — no re-render, no request, no server round-trip — and
 * everything that reads a design token (including ApexCharts and the Inertia progress
 * bar) follows automatically.
 *
 * The chosen palette is replayed by an inline script in `app.blade.php` before first
 * paint, so there is never a flash of the default brand.
 */

export const PALETTE_STORAGE_KEY = 'qms-palette';

/** The brand palette — navy primary, orange accent. */
export const DEFAULT_PALETTE = 'qms';

export interface Palette {
    key: string;
    label: string;
}

/**
 * Every palette offered in the switcher. `qms` leads because it is the brand of record;
 * the rest are the design system's, ordered cool → warm.
 */
export const PALETTES: readonly Palette[] = [
    { key: 'qms', label: 'QMS' },
    { key: 'sky', label: 'Sky' },
    { key: 'navy', label: 'Navy' },
    { key: 'slate', label: 'Slate' },
    { key: 'teal', label: 'Teal' },
    { key: 'mint', label: 'Mint' },
    { key: 'forest', label: 'Forest' },
    { key: 'olive', label: 'Olive' },
    { key: 'sand', label: 'Sand' },
    { key: 'amber', label: 'Amber' },
    { key: 'sunset', label: 'Sunset' },
    { key: 'coral', label: 'Coral' },
    { key: 'burgundy', label: 'Burgundy' },
    { key: 'plum', label: 'Plum' },
    { key: 'purple', label: 'Purple' },
] as const;

function isKnown(key: string | null | undefined): key is string {
    return key != null && PALETTES.some((palette) => palette.key === key);
}

/** The palette currently applied to the document (the inline script has already run). */
export function currentPalette(): string {
    if (typeof document === 'undefined') {
        return DEFAULT_PALETTE;
    }
    const applied = document.documentElement.dataset.palette;

    return isKnown(applied) ? applied : DEFAULT_PALETTE;
}

/**
 * Apply a palette and remember it. Unknown keys are ignored rather than written through:
 * a stale or hand-edited `localStorage` value must never be able to leave the UI with no
 * palette at all (every colour in the app resolves through these variables).
 */
export function applyPalette(key: string): void {
    if (!isKnown(key) || typeof document === 'undefined') {
        return;
    }

    document.documentElement.dataset.palette = key;

    try {
        localStorage.setItem(PALETTE_STORAGE_KEY, key);
    } catch {
        /* storage blocked (private mode) — the choice applies, it just won't persist */
    }
}

/** The display name for a palette key, falling back to the default's. */
export function paletteLabel(key: string): string {
    return (PALETTES.find((palette) => palette.key === key) ?? PALETTES[0]).label;
}
