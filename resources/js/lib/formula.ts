import {
    type ConstantNode,
    create,
    type FunctionNode,
    type MathNode,
    type OperatorNode,
    parseDependencies,
    type ParenthesisNode,
    type SymbolNode,
} from 'mathjs';

import type { FormulaError, OutputType } from '@/types';

// Tree-shake mathjs down to just its expression parser — we only PARSE (then walk the tree
// ourselves), never use its evaluator/matrix/units engine. This keeps the lazy formula chunk
// small instead of pulling the entire library (Arch §10.4).
const { parse } = create(parseDependencies);

/**
 * Frontend formula wrapper (Arch §7.5). mathjs is used ONLY to PARSE the expression into a node
 * tree — we then walk it ourselves with semantics that mirror the backend FormulaEvaluator
 * byte-for-byte, so the live preview matches what the server will store:
 *
 *   - the same six functions, uppercase: SUM / AVG / MIN / MAX / COUNT (1 arg) and IF (3 args);
 *   - null-skipping aggregates (all-null → null, COUNT = count of non-null);
 *   - division by zero (and any non-finite result) → null — the Infinity → null parity;
 *   - any null operand propagates to null; comparisons yield 1 / 0; IF with a null condition → null.
 *
 * This is a UX layer for instant feedback; the server's preview endpoint stays authoritative for
 * dependency resolution and cycle detection (which this layer cannot know).
 */

/** The six supported functions (uppercase) — kept in lock-step with the backend FormulaFunction. */
export const FORMULA_FUNCTIONS = ['SUM', 'AVG', 'MIN', 'MAX', 'COUNT', 'IF'] as const;

const FUNCTION_SET = new Set<string>(FORMULA_FUNCTIONS);

/** A what-if sample: an identifier's stand-in value while authoring (missing → null). */
export type SampleValues = Record<string, number | null>;

export type EvaluateResult =
    | { ok: true; result: number | null }
    | { ok: false; error: FormulaError };

/** Thrown mid-walk for a semantic syntax problem (unknown function, bad arity). */
class FormulaWalkError extends Error {}

/**
 * Parse + evaluate an expression against sample values. Never throws — parse/semantic failures
 * come back as `{ ok: false, error: { type: 'syntax' } }`.
 */
export function evaluateExpression(expression: string, samples: SampleValues = {}): EvaluateResult {
    let root: MathNode;
    try {
        root = parse(expression);
    } catch (error) {
        return { ok: false, error: { type: 'syntax', message: cleanMessage(error) } };
    }

    try {
        return { ok: true, result: evaluateNode(root, samples) };
    } catch (error) {
        if (error instanceof FormulaWalkError) {
            return { ok: false, error: { type: 'syntax', message: error.message } };
        }
        throw error;
    }
}

function evaluateNode(node: MathNode, samples: SampleValues): number | null {
    switch (node.type) {
        case 'ConstantNode': {
            const value = (node as ConstantNode).value;
            return typeof value === 'number' ? value : null;
        }
        case 'SymbolNode': {
            const name = (node as SymbolNode).name;
            return name in samples ? samples[name] : null;
        }
        case 'ParenthesisNode':
            return evaluateNode((node as ParenthesisNode).content, samples);
        case 'OperatorNode':
            return evaluateOperator(node as OperatorNode, samples);
        case 'FunctionNode':
            return evaluateFunction(node as FunctionNode, samples);
        default:
            throw new FormulaWalkError(`Unsupported expression element: ${node.type}.`);
    }
}

function evaluateOperator(node: OperatorNode, samples: SampleValues): number | null {
    const { op, args } = node;

    if (node.isUnary()) {
        const operand = evaluateNode(args[0], samples);
        if (operand === null) return null;
        return op === '-' ? -operand : operand;
    }

    const left = evaluateNode(args[0], samples);
    const right = evaluateNode(args[1], samples);
    if (left === null || right === null) return null;

    switch (op) {
        case '+':
            return finiteOrNull(left + right);
        case '-':
            return finiteOrNull(left - right);
        case '*':
            return finiteOrNull(left * right);
        case '/':
            return right === 0 ? null : finiteOrNull(left / right);
        case '^':
            return finiteOrNull(left ** right);
        case '>':
            return left > right ? 1 : 0;
        case '<':
            return left < right ? 1 : 0;
        case '>=':
            return left >= right ? 1 : 0;
        case '<=':
            return left <= right ? 1 : 0;
        case '==':
            return left === right ? 1 : 0;
        case '!=':
            return left !== right ? 1 : 0;
        default:
            throw new FormulaWalkError(`Unsupported operator "${op}".`);
    }
}

function evaluateFunction(node: FunctionNode, samples: SampleValues): number | null {
    const rawName = node.fn.name;
    const name = rawName.toUpperCase();
    if (!FUNCTION_SET.has(name)) {
        throw new FormulaWalkError(`Unknown function "${rawName}".`);
    }

    if (name === 'IF') {
        if (node.args.length !== 3) {
            throw new FormulaWalkError('IF() expects 3 arguments.');
        }
        const condition = evaluateNode(node.args[0], samples);
        if (condition === null) return null;
        return evaluateNode(node.args[condition !== 0 ? 1 : 2], samples);
    }

    if (node.args.length !== 1) {
        throw new FormulaWalkError(`${name}() expects 1 argument.`);
    }

    // Preview supplies one sample per identifier, so the aggregate folds a single value
    // (null-skipped) — mirroring the backend's per-period aggregation over one pseudo-record.
    const values = node.args
        .map((arg) => evaluateNode(arg, samples))
        .filter((value): value is number => value !== null);

    if (name === 'COUNT') return values.length;
    if (values.length === 0) return null;

    switch (name) {
        case 'SUM':
            return values.reduce((sum, value) => sum + value, 0);
        case 'AVG':
            return values.reduce((sum, value) => sum + value, 0) / values.length;
        case 'MIN':
            return Math.min(...values);
        case 'MAX':
            return Math.max(...values);
        default:
            return null;
    }
}

/** Infinity / NaN → null — the same fail-safe as the backend's division-by-zero sentinel. */
function finiteOrNull(value: number): number | null {
    return Number.isFinite(value) ? value : null;
}

/** mathjs error messages carry a trailing "(char N)"; keep it — it points the author at the spot. */
function cleanMessage(error: unknown): string {
    return error instanceof Error ? error.message : 'The formula could not be parsed.';
}

/**
 * The distinct identifiers an expression references (function names excluded), in first-use
 * order — drives the what-if sample inputs. Returns [] for an unparseable expression.
 */
export function collectIdentifiers(expression: string): string[] {
    let root: MathNode;
    try {
        root = parse(expression);
    } catch {
        return [];
    }

    const seen = new Set<string>();
    const identifiers: string[] = [];
    root.filter((node) => node.type === 'SymbolNode').forEach((node) => {
        const name = (node as SymbolNode).name;
        if (FUNCTION_SET.has(name.toUpperCase()) || seen.has(name)) return;
        seen.add(name);
        identifiers.push(name);
    });

    return identifiers;
}

/** Format a result for display per its output type (no result → an em dash). */
export function formatResult(value: number | null, outputType: OutputType): string {
    if (value === null) return '—';

    switch (outputType) {
        case 'percentage':
            return `${new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 }).format(value)}%`;
        case 'currency':
            return new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value);
        default:
            return new Intl.NumberFormat('en-US', { maximumFractionDigits: 4 }).format(value);
    }
}

/**
 * "Did you mean …" — the closest known identifiers to a mistyped one, by Levenshtein distance
 * (with a length-aware threshold), nearest first, capped at `limit`.
 */
export function suggestIdentifiers(unknown: string, known: string[], limit = 3): string[] {
    const threshold = Math.max(2, Math.ceil(unknown.length / 2));

    return known
        .map((candidate) => ({ candidate, distance: levenshtein(unknown.toLowerCase(), candidate.toLowerCase()) }))
        .filter(({ distance }) => distance <= threshold)
        .sort((a, b) => a.distance - b.distance || a.candidate.localeCompare(b.candidate))
        .slice(0, limit)
        .map(({ candidate }) => candidate);
}

function levenshtein(a: string, b: string): number {
    const rows = a.length + 1;
    const cols = b.length + 1;
    const dp: number[] = Array.from({ length: cols }, (_, i) => i);

    for (let i = 1; i < rows; i++) {
        let prev = dp[0];
        dp[0] = i;
        for (let j = 1; j < cols; j++) {
            const temp = dp[j];
            dp[j] = a[i - 1] === b[j - 1] ? prev : 1 + Math.min(prev, dp[j], dp[j - 1]);
            prev = temp;
        }
    }

    return dp[cols - 1];
}

/**
 * Map a backend `withErrors({ expression })` string (the submit path) into the same structured
 * FormulaError the preview endpoint returns, so one panel handles both channels. The preview
 * JSON already arrives structured; this covers the redirect-with-errors fallback.
 */
export function parseBackendError(message: string): FormulaError {
    if (/circular reference/i.test(message)) {
        const tail = message.split(':').slice(1).join(':');
        const cyclePath = (tail.match(/\d+/g) ?? []).map(Number);
        return { type: 'cycle', message, cyclePath };
    }

    const unknown = message.match(/unknown (?:formula )?reference "([^"]+)"/i);
    if (unknown) {
        return { type: 'unknown_reference', message, reference: unknown[1] };
    }

    return { type: 'syntax', message };
}
