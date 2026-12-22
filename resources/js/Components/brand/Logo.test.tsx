import { fireEvent, render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { QmsLogo, QmsMark, QmsWordmark } from './Logo';

describe('QMS brand', () => {
    it('renders the monogram with an accessible label', () => {
        render(<QmsMark />);

        expect(screen.getByRole('img', { name: 'QMS' })).toBeInTheDocument();
    });

    it('renders the wordmark with the standards caption', () => {
        render(<QmsWordmark />);

        expect(screen.getByText('QMS')).toBeInTheDocument();
        expect(screen.getByText('Quality Standards')).toBeInTheDocument();
    });

    it('falls back to the wordmark when the official logo image is missing', () => {
        render(<QmsLogo />);

        const img = screen.getByAltText('QMS — Quality Management Platform');
        fireEvent.error(img);

        // After the image fails, the SVG lockup renders so the surface never looks broken.
        expect(screen.getByText('QMS')).toBeInTheDocument();
    });
});
