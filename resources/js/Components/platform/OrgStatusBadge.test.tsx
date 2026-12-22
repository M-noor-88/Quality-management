import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { OrgStatusBadge } from '@/Components/platform/OrgStatusBadge';

describe('OrgStatusBadge', () => {
    it('labels each account state', () => {
        const { rerender } = render(<OrgStatusBadge status="active" />);
        expect(screen.getByText('Active')).toBeInTheDocument();

        rerender(<OrgStatusBadge status="suspended" />);
        expect(screen.getByText('Suspended')).toBeInTheDocument();

        rerender(<OrgStatusBadge status="archived" />);
        expect(screen.getByText('Archived')).toBeInTheDocument();
    });
});
