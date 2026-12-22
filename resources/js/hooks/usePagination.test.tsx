import { act, renderHook } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { usePagination } from '@/hooks/usePagination';

const items = ['a', 'b', 'c', 'd', 'e', 'f', 'g'];

describe('usePagination', () => {
    it('reports the range against the total, not just a page number', () => {
        const { result } = renderHook(() => usePagination(items, 5));

        expect(result.current.visible).toEqual(['a', 'b', 'c', 'd', 'e']);
        expect(result.current.from).toBe(1);
        expect(result.current.to).toBe(5);
        expect(result.current.total).toBe(7);
        expect(result.current.pageCount).toBe(2);
    });

    it('leaves the caller free to omit controls when everything fits', () => {
        const { result } = renderHook(() => usePagination(items.slice(0, 3), 5));

        expect(result.current.paginated).toBe(false);
        expect(result.current.pageCount).toBe(1);
    });

    it('does not run past either end', () => {
        const { result } = renderHook(() => usePagination(items, 5));

        act(() => result.current.previous());
        expect(result.current.page).toBe(1);

        act(() => result.current.next());
        act(() => result.current.next());
        expect(result.current.page).toBe(2);
        expect(result.current.visible).toEqual(['f', 'g']);
    });

    it('clamps to the last page when the list shrinks underneath the reader', () => {
        const { result, rerender } = renderHook(({ list }) => usePagination(list, 2), {
            initialProps: { list: items },
        });

        act(() => result.current.goTo(4));
        expect(result.current.page).toBe(4);

        // The dashboard polls every 30 seconds, so a list can shrink while someone sits on the
        // last page. That must render as the new last page, not an empty panel.
        rerender({ list: items.slice(0, 3) });
        expect(result.current.page).toBe(2);
        expect(result.current.visible).toEqual(['c']);
    });

    it('reports an empty list without claiming a first row', () => {
        const { result } = renderHook(() => usePagination([], 5));

        expect(result.current.from).toBe(0);
        expect(result.current.to).toBe(0);
        expect(result.current.paginated).toBe(false);
    });
});
