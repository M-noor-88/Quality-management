import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

import { ConfirmProvider, useConfirm } from './confirm';

function Harness({ onResult }: { onResult: (value: boolean) => void }) {
    const confirm = useConfirm();

    return (
        <button
            onClick={async () =>
                onResult(
                    await confirm({
                        title: 'Delete department',
                        description: 'This cannot be undone.',
                        confirmLabel: 'Delete',
                        destructive: true,
                    }),
                )
            }
        >
            trigger
        </button>
    );
}

describe('ConfirmProvider / useConfirm', () => {
    it('opens a styled dialog and resolves true on confirm', async () => {
        const onResult = vi.fn();
        render(
            <ConfirmProvider>
                <Harness onResult={onResult} />
            </ConfirmProvider>,
        );

        fireEvent.click(screen.getByRole('button', { name: 'trigger' }));

        expect(await screen.findByText('Delete department')).toBeInTheDocument();
        expect(screen.getByText('This cannot be undone.')).toBeInTheDocument();

        fireEvent.click(screen.getByRole('button', { name: 'Delete' }));

        await waitFor(() => expect(onResult).toHaveBeenCalledWith(true));
    });

    it('resolves false when cancelled', async () => {
        const onResult = vi.fn();
        render(
            <ConfirmProvider>
                <Harness onResult={onResult} />
            </ConfirmProvider>,
        );

        fireEvent.click(screen.getByRole('button', { name: 'trigger' }));
        await screen.findByText('Delete department');

        fireEvent.click(screen.getByRole('button', { name: 'Cancel' }));

        await waitFor(() => expect(onResult).toHaveBeenCalledWith(false));
    });

    it('falls back to the native dialog outside the provider', async () => {
        const spy = vi.spyOn(window, 'confirm').mockReturnValue(true);
        const onResult = vi.fn();

        render(<Harness onResult={onResult} />);
        fireEvent.click(screen.getByRole('button', { name: 'trigger' }));

        await waitFor(() => expect(onResult).toHaveBeenCalledWith(true));
        expect(spy).toHaveBeenCalled();
        spy.mockRestore();
    });
});
