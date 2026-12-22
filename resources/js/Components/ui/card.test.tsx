import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { Card, CardContent, CardTitle } from './card';

describe('Card', () => {
    it('renders title and content', () => {
        render(
            <Card>
                <CardTitle>Closure Rate</CardTitle>
                <CardContent>87.5%</CardContent>
            </Card>,
        );

        expect(screen.getByText('Closure Rate')).toBeInTheDocument();
        expect(screen.getByText('87.5%')).toBeInTheDocument();
    });
});
