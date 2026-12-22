import { fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

import { FieldInput } from './FieldInput';

describe('FieldInput factory', () => {
    it('renders a number input and emits a number', () => {
        const onChange = vi.fn();
        render(<FieldInput type="number" value={null} onChange={onChange} id="n" />);

        const input = screen.getByRole('spinbutton');
        fireEvent.change(input, { target: { value: '42' } });
        expect(onChange).toHaveBeenCalledWith(42);
    });

    it('renders a text input and emits a string', () => {
        const onChange = vi.fn();
        render(<FieldInput type="text" value="" onChange={onChange} id="t" />);

        fireEvent.change(screen.getByRole('textbox'), { target: { value: 'hello' } });
        expect(onChange).toHaveBeenCalledWith('hello');
    });

    it('renders a dropdown limited to allowed values', () => {
        render(
            <FieldInput
                type="dropdown"
                value={null}
                onChange={() => {}}
                rules={{ allowed_values: ['Low', 'High'] }}
            />,
        );

        expect(screen.getByRole('option', { name: 'Low' })).toBeInTheDocument();
        expect(screen.getByRole('option', { name: 'High' })).toBeInTheDocument();
    });

    it('renders a boolean toggle and flips the value', () => {
        const onChange = vi.fn();
        render(<FieldInput type="boolean" value={false} onChange={onChange} />);

        fireEvent.click(screen.getByRole('switch'));
        expect(onChange).toHaveBeenCalledWith(true);
    });

    it('flips a boolean when the visible track is clicked, not just the input', () => {
        // The checkbox is hidden visually, so the track is the only thing a user can aim at.
        // Clicking it only works because the switch is wrapped in a <label>; this test asserts
        // the hit target rather than the input the previous test reaches directly.
        const onChange = vi.fn();
        const { container } = render(
            <FieldInput type="boolean" value={false} onChange={onChange} />,
        );

        const track = container.querySelector('.ts-track');
        expect(track).not.toBeNull();

        fireEvent.click(track as Element);
        expect(onChange).toHaveBeenCalledWith(true);
    });

    it('keeps the boolean toggle out of the accessible name', () => {
        // The Yes/No caption is decorative — the switch already announces its own state.
        render(<FieldInput type="boolean" value onChange={() => {}} />);

        expect(screen.getByRole('switch')).toBeChecked();
        expect(screen.queryByText('Yes')).toHaveAttribute('aria-hidden', 'true');
    });

    it('shows a non-interactive placeholder for file fields', () => {
        render(<FieldInput type="file" value={null} onChange={() => {}} />);
        expect(screen.getByText(/attached during data entry/i)).toBeInTheDocument();
    });
});
