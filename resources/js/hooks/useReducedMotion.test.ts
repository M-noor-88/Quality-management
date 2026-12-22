import { act, renderHook } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { useReducedMotion } from '@/hooks/useReducedMotion';

interface FakeMql {
    matches: boolean;
    addEventListener: (type: string, cb: () => void) => void;
    removeEventListener: (type: string, cb: () => void) => void;
    fire: () => void;
}

function mockMatchMedia(initial: boolean): FakeMql {
    const listeners = new Set<() => void>();
    const mql: FakeMql = {
        matches: initial,
        addEventListener: (_type, cb) => listeners.add(cb),
        removeEventListener: (_type, cb) => listeners.delete(cb),
        fire: () => listeners.forEach((cb) => cb()),
    };
    vi.stubGlobal('matchMedia', vi.fn(() => mql));

    return mql;
}

afterEach(() => {
    vi.unstubAllGlobals();
});

describe('useReducedMotion', () => {
    it('returns false when matchMedia is unavailable', () => {
        vi.stubGlobal('matchMedia', undefined); // override the test-setup polyfill
        const { result } = renderHook(() => useReducedMotion());
        expect(result.current).toBe(false);
    });

    it('reflects an initial reduce preference', () => {
        mockMatchMedia(true);
        const { result } = renderHook(() => useReducedMotion());
        expect(result.current).toBe(true);
    });

    it('reacts when the preference changes', () => {
        const mql = mockMatchMedia(false);
        const { result } = renderHook(() => useReducedMotion());
        expect(result.current).toBe(false);

        act(() => {
            mql.matches = true;
            mql.fire();
        });
        expect(result.current).toBe(true);
    });
});
