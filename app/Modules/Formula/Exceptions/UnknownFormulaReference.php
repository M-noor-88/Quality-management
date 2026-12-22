<?php

declare(strict_types=1);

namespace App\Modules\Formula\Exceptions;

use RuntimeException;

/**
 * Thrown at evaluation time when a calculated field references another calculated field that
 * can no longer be resolved or loaded — a dangling reference left behind after the referenced
 * formula was deleted (its dependency row cascades away, but the stored expression still names
 * it). An integrity guard, distinct from the authoring-time UnknownFieldReference (R-8).
 */
final class UnknownFormulaReference extends RuntimeException
{
    public function __construct(public readonly string $reference)
    {
        parent::__construct("Unknown formula reference \"{$reference}\": the referenced calculated field no longer exists.");
    }
}
