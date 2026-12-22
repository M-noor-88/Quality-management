import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { Button } from './button';

describe('Button', () => {
    it('renders its label as an accessible button', () => {
        render(<Button>Save changes</Button>);

        expect(screen.getByRole('button', { name: 'Save changes' })).toBeInTheDocument();
    });

    it('applies the variant token classes', () => {
        render(<Button variant="destructive">Delete</Button>);

        expect(screen.getByRole('button', { name: 'Delete' })).toHaveClass('bg-destructive');
    });

    it('renders as a child element when asChild is set', () => {
        render(
            <Button asChild>
                <a href="/health">Open health</a>
            </Button>,
        );

        expect(screen.getByRole('link', { name: 'Open health' })).toHaveAttribute('href', '/health');
    });
});
