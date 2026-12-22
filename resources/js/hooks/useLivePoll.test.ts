import { renderHook } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { useLivePoll } from '@/hooks/useLivePoll';

const reload = vi.fn();
vi.mock('@inertiajs/react', () => ({ router: { reload: (...a: unknown[]) => reload(...a) } }));

function setVisibility(state: 'visible' | 'hidden'): void {
    Object.defineProperty(document, 'visibilityState', { configurable: true, get: () => state });
    document.dispatchEvent(new Event('visibilitychange'));
}

describe('useLivePoll', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        reload.mockClear();
        Object.defineProperty(document, 'visibilityState', { configurable: true, get: () => 'visible' });
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('reloads only the named props on the interval', () => {
        renderHook(() => useLivePoll(['analytics'], 1000));
        expect(reload).not.toHaveBeenCalled();

        vi.advanceTimersByTime(2000);
        expect(reload).toHaveBeenCalledTimes(2);
        expect(reload).toHaveBeenLastCalledWith({ only: ['analytics'] });
    });

    it('pauses while the tab is hidden and catches up when visible again', () => {
        renderHook(() => useLivePoll(['analytics'], 1000));

        setVisibility('hidden');
        reload.mockClear();
        vi.advanceTimersByTime(3000);
        expect(reload).not.toHaveBeenCalled(); // paused

        setVisibility('visible');
        expect(reload).toHaveBeenCalledTimes(1); // immediate catch-up
    });

    it('stops polling after unmount', () => {
        const { unmount } = renderHook(() => useLivePoll(['analytics'], 1000));
        unmount();
        reload.mockClear();

        vi.advanceTimersByTime(5000);
        expect(reload).not.toHaveBeenCalled();
    });

    it('does nothing when no props are named', () => {
        renderHook(() => useLivePoll([], 1000));
        vi.advanceTimersByTime(5000);
        expect(reload).not.toHaveBeenCalled();
    });
});
