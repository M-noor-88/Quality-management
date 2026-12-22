import { describe, expect, it } from 'vitest';

import { panelAlignment } from '@/Components/app-shell/ThemeSwitcher';

/*
| The palette panel is 320px wide and opens from one edge of its trigger. `end` grows it
| toward the inline-start edge (the design's default); `start` grows it the other way.
| Picking the wrong one runs it off-screen — which is what a fixed anchor did on the
| sign-in topbar, where the switcher sits at the start of the bar.
*/

const VIEWPORT = 1440;

describe('panelAlignment', () => {
    it('keeps the design default when the switcher is at the end of a wide bar', () => {
        // App header: trigger near the right edge, plenty of room to its left.
        expect(panelAlignment(1280, 1400, VIEWPORT, false)).toBe('end');
    });

    it('flips when the switcher is at the start of the bar', () => {
        // Sign-in topbar: trigger at the far left — anchoring at the end would put the
        // panel's left edge at roughly -180px.
        expect(panelAlignment(26, 140, VIEWPORT, false)).toBe('start');
    });

    it('flips exactly at the point the panel stops fitting', () => {
        expect(panelAlignment(200, 332, VIEWPORT, false)).toBe('end'); // 332 ≥ 320 + 12
        expect(panelAlignment(199, 331, VIEWPORT, false)).toBe('start');
    });

    it('mirrors the reasoning under RTL', () => {
        // In RTL the panel grows toward the right, so the room that matters is measured
        // from the trigger's left edge to the viewport's right edge.
        expect(panelAlignment(100, 220, VIEWPORT, true)).toBe('end');
        expect(panelAlignment(1300, 1420, VIEWPORT, true)).toBe('start');
    });

    it('falls back to start on a viewport narrower than the panel', () => {
        expect(panelAlignment(20, 140, 360, false)).toBe('start');
    });
});
