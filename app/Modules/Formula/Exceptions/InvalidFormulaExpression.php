<?php

declare(strict_types=1);

namespace App\Modules\Formula\Exceptions;

use RuntimeException;

/**
 * Thrown by the parser when an expression is syntactically invalid — an empty string, an
 * unexpected/unknown token, unbalanced parentheses, trailing input, or a function called with
 * the wrong arity / an unknown name (Arch §7.4). Surfaced as a validation error on `expression`
 * (R-8 — a specific exception, never a generic one).
 */
final class InvalidFormulaExpression extends RuntimeException
{
    public static function make(string $reason): self
    {
        return new self($reason);
    }
}
