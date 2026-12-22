<?php

declare(strict_types=1);

use App\Modules\Formula\Services\FormulaEvaluator;
use App\Modules\Formula\Services\FormulaParser;

/*
| FormulaEvaluator (DB-less preview path): operators, precedence, the six functions, null
| propagation, and division-by-zero → null (Arch §7.4). Multi-record null-skipping aggregates
| are exercised in the DB-backed FormulaEvaluationTest.
*/

function evalExpr(string $expression, array $values = []): ?float
{
    return (new FormulaEvaluator)->evaluateAst((new FormulaParser)->parse($expression), $values);
}

it('evaluates arithmetic with correct precedence and associativity', function () {
    expect(evalExpr('1+2*3'))->toBe(7.0);
    expect(evalExpr('(1+2)*3'))->toBe(9.0);
    expect(evalExpr('10-3-2'))->toBe(5.0);
    expect(evalExpr('2^3^2'))->toBe(512.0); // right-assoc: 2^(3^2)
    expect(evalExpr('6/2'))->toBe(3.0);
    expect(evalExpr('-5+3'))->toBe(-2.0);
    expect(evalExpr('2^-1'))->toBe(0.5);
});

it('evaluates every comparison operator to 1.0 / 0.0', function () {
    expect(evalExpr('3>2'))->toBe(1.0);
    expect(evalExpr('2>3'))->toBe(0.0);
    expect(evalExpr('2>=2'))->toBe(1.0);
    expect(evalExpr('2<=1'))->toBe(0.0);
    expect(evalExpr('2==2'))->toBe(1.0);
    expect(evalExpr('2!=2'))->toBe(0.0);
    expect(evalExpr('1<2'))->toBe(1.0);
});

it('evaluates the six functions', function () {
    expect(evalExpr('SUM(x)', ['x' => 5]))->toBe(5.0);
    expect(evalExpr('AVG(x)', ['x' => 5]))->toBe(5.0);
    expect(evalExpr('MIN(x)', ['x' => 5]))->toBe(5.0);
    expect(evalExpr('MAX(x)', ['x' => 5]))->toBe(5.0);
    expect(evalExpr('COUNT(x)', ['x' => 5]))->toBe(1.0);
    expect(evalExpr('COUNT(x)', ['x' => null]))->toBe(0.0); // null skipped
    expect(evalExpr('IF(1, 10, 20)'))->toBe(10.0);
    expect(evalExpr('IF(0, 10, 20)'))->toBe(20.0);
    expect(evalExpr('IF(x>y, x, y)', ['x' => 5, 'y' => 3]))->toBe(5.0);
    expect(evalExpr('IF(x>y, x, y)', ['x' => 2, 'y' => 3]))->toBe(3.0);
});

it('returns null on division by zero and propagates it', function () {
    expect(evalExpr('5/0'))->toBeNull();
    expect(evalExpr('(5/0)+1'))->toBeNull();
    expect(evalExpr('total/closed', ['total' => 5, 'closed' => 0]))->toBeNull();
    expect(evalExpr('0^-1'))->toBeNull(); // non-finite guarded like div-by-zero
});

it('propagates null through arithmetic, comparison and IF', function () {
    expect(evalExpr('a+b', ['a' => null, 'b' => 2]))->toBeNull();
    expect(evalExpr('missing+1'))->toBeNull();          // unknown sample → null
    expect(evalExpr('a>b', ['a' => null, 'b' => 2]))->toBeNull();
    expect(evalExpr('-a', ['a' => null]))->toBeNull();
    expect(evalExpr('IF(a, 1, 2)', ['a' => null]))->toBeNull();
});

it('computes the canonical closure-rate KPI', function () {
    expect(evalExpr('(closed/total)*100', ['closed' => 7, 'total' => 10]))->toBe(70.0);
});

it('coerces boolean samples to 1.0 / 0.0', function () {
    expect(evalExpr('IF(flag, 1, 0)', ['flag' => true]))->toBe(1.0);
    expect(evalExpr('IF(flag, 1, 0)', ['flag' => false]))->toBe(0.0);
});
