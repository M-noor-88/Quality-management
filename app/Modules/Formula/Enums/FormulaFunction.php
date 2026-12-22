<?php

declare(strict_types=1);

namespace App\Modules\Formula\Enums;

/**
 * The six supported formula functions (Arch §7.4). Stored uppercase in the AST. The aggregates
 * (SUM/AVG/MIN/MAX/COUNT) take one argument and skip nulls; IF takes a condition + two branches.
 * Centralizing the names + arity here keeps the parser, evaluator and frontend wrapper in sync
 * (R-8 — no magic strings scattered across the engine).
 */
enum FormulaFunction: string
{
    case Sum = 'SUM';
    case Avg = 'AVG';
    case Min = 'MIN';
    case Max = 'MAX';
    case Count = 'COUNT';
    case If = 'IF';

    /** Exact argument count this function requires. */
    public function arity(): int
    {
        return $this === self::If ? 3 : 1;
    }

    /** Resolve a (case-insensitive) name to a function, or null if it is not one of the six. */
    public static function tryFromName(string $name): ?self
    {
        return self::tryFrom(strtoupper($name));
    }
}
