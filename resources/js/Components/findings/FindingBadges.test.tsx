import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { FindingSeverityBadge } from '@/Components/findings/FindingSeverityBadge';
import { FindingStatusBadge } from '@/Components/findings/FindingStatusBadge';
import type { FindingSeverity, FindingStatus } from '@/types';

describe('FindingSeverityBadge', () => {
    it.each<[FindingSeverity, string]>([
        ['major', 'Major'],
        ['minor', 'Minor'],
        ['info', 'Info'],
    ])('labels %s severity', (severity, label) => {
        render(<FindingSeverityBadge severity={severity} />);
        expect(screen.getByText(label)).toBeInTheDocument();
    });
});

describe('FindingStatusBadge', () => {
    it.each<[FindingStatus, string]>([
        ['open', 'Open'],
        ['in_progress', 'In Progress'],
        ['pending_verification', 'Pending Verification'],
        ['closed', 'Closed'],
        ['reopened', 'Reopened'],
    ])('labels %s status', (status, label) => {
        render(<FindingStatusBadge status={status} />);
        expect(screen.getByText(label)).toBeInTheDocument();
    });
});
