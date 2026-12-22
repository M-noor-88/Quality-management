import { act, renderHook } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { useCountUp } from '@/hooks/useCountUp';

function mockReduceMotion(matches: boolean): void {
    vi.stubGlobal('matchMedia', vi.fn(() => ({
        matches,
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
    })));
}

afterEach(() => {
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
});

describe('useCountUp', () => {
    it('returns the final value immediately under reduced motion', () => {
        mockReduceMotion(true);
        const { result } = renderHook(() => useCountUp(42));
        expect(result.current).toBe(42);
    });

    it('animates from 0 up to the target when motion is allowed', () => {
        mockReduceMotion(false);

        // Drive requestAnimationFrame manually so we control the tween.
        let frame: ((ts: number) => void) | null = null;
        vi.stubGlobal('requestAnimationFrame', (cb: (ts: number) => void) => {
            frame = cb;

            return 1;
        });
        vi.stubGlobal('cancelAnimationFrame', vi.fn());

        const { result } = renderHook(() => useCountUp(80, 600));
        expect(result.current).toBe(0); // starts below the target → it counts up

        act(() => frame?.(1000)); // first frame: establishes the start timestamp
        act(() => frame?.(1600)); // 600ms later: progress complete
        expect(result.current).toBe(80);
    });
});
