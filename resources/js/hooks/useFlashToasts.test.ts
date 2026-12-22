import { renderHook } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { useFlashToasts } from '@/hooks/useFlashToasts';
import type { SharedProps } from '@/types';

const success = vi.fn();
const error = vi.fn();
vi.mock('sonner', () => ({ toast: { success: (...a: unknown[]) => success(...a), error: (...a: unknown[]) => error(...a) } }));

function flash(partial: Partial<SharedProps['flash']> = {}): SharedProps['flash'] {
    return { success: undefined, error: undefined, temporaryPassword: undefined, ...partial };
}

beforeEach(() => {
    success.mockClear();
    error.mockClear();
});

describe('useFlashToasts', () => {
    it('toasts a success message once, even across re-renders with the same flash', () => {
        const { rerender } = renderHook(({ f }) => useFlashToasts(f), {
            initialProps: { f: flash({ success: 'Saved.' }) },
        });
        expect(success).toHaveBeenCalledWith('Saved.');
        expect(success).toHaveBeenCalledTimes(1);

        rerender({ f: flash({ success: 'Saved.' }) }); // same message — must not re-toast
        expect(success).toHaveBeenCalledTimes(1);
    });

    it('toasts again when the message changes', () => {
        const { rerender } = renderHook(({ f }) => useFlashToasts(f), {
            initialProps: { f: flash({ success: 'First.' }) },
        });
        rerender({ f: flash({ success: 'Second.' }) });

        expect(success).toHaveBeenCalledTimes(2);
        expect(success).toHaveBeenLastCalledWith('Second.');
    });

    it('routes errors to the error channel', () => {
        renderHook(() => useFlashToasts(flash({ error: 'Something failed.' })));
        expect(error).toHaveBeenCalledWith('Something failed.');
        expect(success).not.toHaveBeenCalled();
    });

    it('does nothing without a flash message', () => {
        renderHook(() => useFlashToasts(flash()));
        expect(success).not.toHaveBeenCalled();
        expect(error).not.toHaveBeenCalled();
    });
});
