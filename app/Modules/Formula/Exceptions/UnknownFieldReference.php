<?php

declare(strict_types=1);

namespace App\Modules\Formula\Exceptions;

use RuntimeException;

/**
 * Thrown at dependency-extraction (authoring) time when an identifier in the expression names
 * neither a field nor a calculated field in the activity. This is the authoring gatekeeper:
 * every identifier must resolve to something the user can see. Contrast with
 * UnknownFormulaReference, which is an evaluation-time integrity guard (R-8).
 */
final class UnknownFieldReference extends RuntimeException
{
    public function __construct(public readonly string $reference)
    {
        parent::__construct("Unknown reference \"{$reference}\": no field or calculated field with that name in this activity.");
    }
}
