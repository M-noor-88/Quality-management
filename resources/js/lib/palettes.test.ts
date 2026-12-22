import { beforeEach, describe, expect, it } from 'vitest';

import {
    applyPalette,
    currentPalette,
    DEFAULT_PALETTE,
    PALETTE_STORAGE_KEY,
    paletteLabel,
    PALETTES,
} from '@/lib/palettes';

describe('palettes', () => {
    beforeEach(() => {
        localStorage.clear();
        delete document.documentElement.dataset.palette;
    });

    it('offers every palette the stylesheet defines, with qms first', () => {
        expect(PALETTES[0].key).toBe(DEFAULT_PALETTE);
        expect(PALETTES).toHaveLength(15);
        expect(new Set(PALETTES.map((p) => p.key)).size).toBe(15);
    });

    it('falls back to the brand palette when nothing is stamped', () => {
        expect(currentPalette()).toBe(DEFAULT_PALETTE);
    });

    it('applying a palette stamps the document and persists the choice', () => {
        applyPalette('forest');

        expect(document.documentElement.dataset.palette).toBe('forest');
        expect(localStorage.getItem(PALETTE_STORAGE_KEY)).toBe('forest');
        expect(currentPalette()).toBe('forest');
    });

    it('ignores an unknown key rather than leaving the UI unthemed', () => {
        applyPalette('sunset');
        applyPalette('not-a-palette');

        // Every colour in the app resolves through these variables, so a stale or
        // hand-edited storage value must never be written through.
        expect(document.documentElement.dataset.palette).toBe('sunset');
        expect(localStorage.getItem(PALETTE_STORAGE_KEY)).toBe('sunset');
    });

    it('reports the default palette when the stamped value is unrecognised', () => {
        document.documentElement.dataset.palette = 'legacy-theme';

        expect(currentPalette()).toBe(DEFAULT_PALETTE);
    });

    it('labels palettes in English, falling back to the default', () => {
        expect(paletteLabel('qms')).toBe('QMS');
        expect(paletteLabel('burgundy')).toBe('Burgundy');
        expect(paletteLabel('nope')).toBe('QMS');
    });
});
