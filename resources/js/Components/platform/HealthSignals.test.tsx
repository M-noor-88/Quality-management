import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { HealthSignals } from '@/Components/platform/HealthSignals';
import type { HealthSignal, HealthState } from '@/types';

function signal(partial: Partial<HealthSignal> = {}): HealthSignal {
    return {
        key: 'rollup',
        label: 'Data freshness',
        state: 'ok',
        headline: '12 min',
        detail: 'Every client was rolled up in the last run.',
        ...partial,
    };
}

describe('HealthSignals', () => {
    it('states every verdict as a word, not only as a colour', () => {
        // DESIGN.md §28: never communicate a critical state through colour alone. This is the text
        // a screen reader and a monochrome display both get, so it has to be present for every
        // state the server can send — not just the alarming ones.
        const states: HealthState[] = ['ok', 'warn', 'down', 'info', 'idle'];

        render(
            <HealthSignals
                signals={states.map((state, index) => signal({ state, label: `Signal ${index}` }))}
            />,
        );

        expect(screen.getByText('Healthy')).toBeInTheDocument();
        expect(screen.getByText('Attention')).toBeInTheDocument();
        expect(screen.getByText('Action needed')).toBeInTheDocument();
        expect(screen.getByText('For info')).toBeInTheDocument();
        expect(screen.getByText('Not measured')).toBeInTheDocument();
    });

    it('does not read an unmeasured signal as a healthy one', () => {
        // `idle` is the state that matters most to keep separate. A platform with no clients, or a
        // figure the rollup has not collected yet, has not earned a green verdict.
        const { container } = render(<HealthSignals signals={[signal({ state: 'idle' })]} />);

        expect(container.querySelector('.health-signal.is-idle')).not.toBeNull();
        expect(container.querySelector('.health-signal.is-ok')).toBeNull();
        expect(screen.queryByText('Healthy')).not.toBeInTheDocument();
    });

    it('carries a supporting line beside every figure', () => {
        // Rule 6: a figure with no denominator or consequence is decoration. "Not running" without
        // "every figure in the Console is frozen" is an alarm nobody knows how to act on.
        render(
            <HealthSignals
                signals={[
                    signal({
                        state: 'down',
                        headline: 'Not running',
                        detail: 'Every figure in the Console is frozen at its last run.',
                    }),
                ]}
            />,
        );

        expect(screen.getByText('Not running')).toBeInTheDocument();
        expect(
            screen.getByText('Every figure in the Console is frozen at its last run.'),
        ).toBeInTheDocument();
    });
});
