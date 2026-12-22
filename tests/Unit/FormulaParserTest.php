<?php

declare(strict_types=1);

use App\Modules\Formula\Exceptions\InvalidFormulaExpression;
use App\Modules\Formula\Services\FormulaParser;

/*
| FormulaParser: tokenizer + recursive-descent → AST. Precedence, associativity, functions,
| comparisons, and the syntax errors that must be rejected (Arch §7.2/§7.3).
*/

function parseExpr(string $expression): array
{
    return (new FormulaParser)->parse($expression);
}

it('parses numbers and identifiers', function () {
    expect(parseExpr('42'))->toEqual(['type' => 'num', 'value' => 42]);
    expect(parseExpr('95.5'))->toEqual(['type' => 'num', 'value' => 95.5]);
    expect(parseExpr('.5'))->toEqual(['type' => 'num', 'value' => 0.5]);
    expect(parseExpr('closed'))->toEqual(['type' => 'id', 'name' => 'closed']);
});

it('matches the ERD AST shape exactly', function () {
    expect(parseExpr('closed/total'))->toEqual([
        'type' => 'bin', 'op' => '/',
        'left' => ['type' => 'id', 'name' => 'closed'],
        'right' => ['type' => 'id', 'name' => 'total'],
    ]);
});

it('honors multiplicative-over-additive precedence', function () {
    expect(parseExpr('1+2*3'))->toEqual([
        'type' => 'bin', 'op' => '+',
        'left' => ['type' => 'num', 'value' => 1],
        'right' => ['type' => 'bin', 'op' => '*', 'left' => ['type' => 'num', 'value' => 2], 'right' => ['type' => 'num', 'value' => 3]],
    ]);
});

it('parses addition left-associatively', function () {
    expect(parseExpr('10-3-2'))->toEqual([
        'type' => 'bin', 'op' => '-',
        'left' => ['type' => 'bin', 'op' => '-', 'left' => ['type' => 'num', 'value' => 10], 'right' => ['type' => 'num', 'value' => 3]],
        'right' => ['type' => 'num', 'value' => 2],
    ]);
});

it('parses power right-associatively', function () {
    expect(parseExpr('2^3^2'))->toEqual([
        'type' => 'bin', 'op' => '^',
        'left' => ['type' => 'num', 'value' => 2],
        'right' => ['type' => 'bin', 'op' => '^', 'left' => ['type' => 'num', 'value' => 3], 'right' => ['type' => 'num', 'value' => 2]],
    ]);
});

it('parses unary minus and parentheses', function () {
    expect(parseExpr('-a'))->toEqual(['type' => 'un', 'op' => '-', 'operand' => ['type' => 'id', 'name' => 'a']]);
    expect(parseExpr('(a+b)*c'))->toEqual([
        'type' => 'bin', 'op' => '*',
        'left' => ['type' => 'bin', 'op' => '+', 'left' => ['type' => 'id', 'name' => 'a'], 'right' => ['type' => 'id', 'name' => 'b']],
        'right' => ['type' => 'id', 'name' => 'c'],
    ]);
});

it('parses every comparison operator into a cmp node', function () {
    foreach (['>', '<', '>=', '<=', '==', '!='] as $op) {
        expect(parseExpr("a {$op} b"))->toEqual([
            'type' => 'cmp', 'op' => $op,
            'left' => ['type' => 'id', 'name' => 'a'],
            'right' => ['type' => 'id', 'name' => 'b'],
        ]);
    }
});

it('parses the six functions, normalizing names to uppercase', function () {
    foreach (['SUM', 'AVG', 'MIN', 'MAX', 'COUNT'] as $fn) {
        expect(parseExpr("{$fn}(a)"))->toEqual(['type' => 'fn', 'name' => $fn, 'args' => [['type' => 'id', 'name' => 'a']]]);
    }

    expect(parseExpr('sum(a)')['name'])->toBe('SUM'); // case-insensitive
    expect(parseExpr('IF(a>b, a, b)'))->toEqual([
        'type' => 'fn', 'name' => 'IF', 'args' => [
            ['type' => 'cmp', 'op' => '>', 'left' => ['type' => 'id', 'name' => 'a'], 'right' => ['type' => 'id', 'name' => 'b']],
            ['type' => 'id', 'name' => 'a'],
            ['type' => 'id', 'name' => 'b'],
        ],
    ]);
});

it('rejects malformed expressions', function (string $expression) {
    expect(fn () => parseExpr($expression))->toThrow(InvalidFormulaExpression::class);
})->with([
    'empty' => [''],
    'whitespace only' => ['   '],
    'trailing tokens' => ['1 2'],
    'unbalanced open' => ['(1+2'],
    'unbalanced close' => ['1+2)'],
    'bad character' => ['a & b'],
    'dangling operator' => ['1 +'],
    'empty parens' => ['()'],
    'lone equals' => ['a = b'],
    'unknown function' => ['FOO(x)'],
    'aggregate wrong arity' => ['SUM(a, b)'],
    'if wrong arity' => ['IF(a, b)'],
]);
