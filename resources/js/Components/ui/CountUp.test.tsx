import { render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { CountUp } from '@/Components/ui/CountUp';

/** Force reduced motion so the value renders at its final figure (no rAF needed). */
function reduceMotion(): void {
    vi.stubGlobal('matchMedia', vi.fn(() => ({
        matches: true,
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
    })));
}

afterEach(() => {
    vi.unstubAllGlobals();
});

describe('CountUp', () => {
    it('renders an integer count', () => {
        reduceMotion();
        render(<CountUp value={128} />);
        expect(screen.getByText('128')).toBeInTheDocument();
    });

    it('renders a whole percentage', () => {
        reduceMotion();
        render(<CountUp value={50} format="percent" />);
        expect(screen.getByText('50%')).toBeInTheDocument();
    });

    it('keeps one decimal for a fractional percentage', () => {
        reduceMotion();
        render(<CountUp value={33.3} format="percent" />);
        expect(screen.getByText('33.3%')).toBeInTheDocument();
    });
});
