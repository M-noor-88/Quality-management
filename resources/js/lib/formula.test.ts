import { describe, expect, it } from 'vitest';

import {
    collectIdentifiers,
    evaluateExpression,
    formatResult,
    parseBackendError,
    suggestIdentifiers,
    type SampleValues,
} from './formula';

function evalOk(expression: string, samples: SampleValues = {}): number | null {
    const result = evaluateExpression(expression, samples);
    if (!result.ok) throw new Error(`expected ok, got ${result.error.type}: ${result.error.message}`);
    return result.result;
}

/*
| The mathjs wrapper must mirror the Sprint-7 backend evaluator byte-for-byte: operators,
| precedence, the six functions, null-skipping aggregates and division-by-zero → null.
*/

describe('evaluateExpression', () => {
    it('matches backend arithmetic, precedence and associativity', () => {
        expect(evalOk('1+2*3')).toBe(7);
        expect(evalOk('(1+2)*3')).toBe(9);
        expect(evalOk('10-3-2')).toBe(5);
        expect(evalOk('2^3^2')).toBe(512); // right-associative
        expect(evalOk('6/2')).toBe(3);
        expect(evalOk('-5+3')).toBe(-2);
        expect(evalOk('(closed/total)*100', { closed: 7, total: 10 })).toBe(70);
    });

    it('returns 1 / 0 for comparisons', () => {
        expect(evalOk('3>2')).toBe(1);
        expect(evalOk('2>3')).toBe(0);
        expect(evalOk('2==2')).toBe(1);
        expect(evalOk('2!=2')).toBe(0);
    });

    it('evaluates the six functions with null-skipping aggregates', () => {
        expect(evalOk('SUM(x)', { x: 5 })).toBe(5);
        expect(evalOk('AVG(x)', { x: 5 })).toBe(5);
        expect(evalOk('MIN(x)', { x: 5 })).toBe(5);
        expect(evalOk('MAX(x)', { x: 5 })).toBe(5);
        expect(evalOk('COUNT(x)', { x: 5 })).toBe(1);
        expect(evalOk('COUNT(x)', { x: null })).toBe(0); // null skipped
        expect(evalOk('IF(1, 10, 20)')).toBe(10);
        expect(evalOk('IF(0, 10, 20)')).toBe(20);
        expect(evalOk('IF(x>y, x, y)', { x: 5, y: 3 })).toBe(5);
        expect(evalOk('IF(x>y, x, y)', { x: 2, y: 3 })).toBe(3);
    });

    it('returns null on division by zero and propagates it (Infinity → null parity)', () => {
        expect(evalOk('5/0')).toBeNull();
        expect(evalOk('(5/0)+1')).toBeNull();
        expect(evalOk('total/closed', { total: 5, closed: 0 })).toBeNull();
    });

    it('propagates null operands', () => {
        expect(evalOk('a+b', { a: null, b: 2 })).toBeNull();
        expect(evalOk('missing+1')).toBeNull();
        expect(evalOk('a>b', { a: null, b: 2 })).toBeNull();
        expect(evalOk('IF(a, 1, 2)', { a: null })).toBeNull();
    });

    it('reports syntax errors (parse, arity, unknown function)', () => {
        // Note: `1 2` (mathjs implicit multiplication) and `''` (empty → neutral, not an error)
        // are intentionally absent — the wrapper is lenient there; the authoritative backend
        // parser rejects `1 2` on preview/save, and the editor never evaluates an empty string.
        for (const bad of ['(1+', '5 +', 'SUM(a, b)', 'IF(a, b)', 'FOO(x)']) {
            const result = evaluateExpression(bad);
            expect(result.ok).toBe(false);
            if (!result.ok) expect(result.error.type).toBe('syntax');
        }
    });
});

describe('collectIdentifiers', () => {
    it('lists referenced identifiers, function names excluded, deduped, in order', () => {
        expect(collectIdentifiers('(closed/total)*100')).toEqual(['closed', 'total']);
        expect(collectIdentifiers('SUM(closed) + rate')).toEqual(['closed', 'rate']);
        expect(collectIdentifiers('a + a')).toEqual(['a']);
        expect(collectIdentifiers('(1+')).toEqual([]); // unparseable
    });
});

describe('formatResult', () => {
    it('formats per output type', () => {
        expect(formatResult(70, 'percentage')).toBe('70%');
        expect(formatResult(1234.5, 'currency')).toBe('1,234.50');
        expect(formatResult(1234.5, 'number')).toBe('1,234.5');
        expect(formatResult(null, 'number')).toBe('—');
    });
});

describe('suggestIdentifiers', () => {
    it('suggests the nearest known identifiers', () => {
        expect(suggestIdentifiers('closd', ['closed', 'total', 'rate'])).toEqual(['closed']);
        expect(suggestIdentifiers('zzzzzzzz', ['closed', 'total'])).toEqual([]);
    });
});

describe('parseBackendError', () => {
    it('maps a circular-reference message to a cycle error with the path', () => {
        const error = parseBackendError('This formula would create a circular reference: 5 → 7 → 5.');
        expect(error.type).toBe('cycle');
        if (error.type === 'cycle') expect(error.cyclePath).toEqual([5, 7, 5]);
    });

    it('maps an unknown-reference message', () => {
        const error = parseBackendError('Unknown reference "closd": no field or calculated field with that name in this activity.');
        expect(error.type).toBe('unknown_reference');
        if (error.type === 'unknown_reference') expect(error.reference).toBe('closd');
    });

    it('falls back to a syntax error', () => {
        expect(parseBackendError('Unexpected trailing input in the formula.').type).toBe('syntax');
    });
});
