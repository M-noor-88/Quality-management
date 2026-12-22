<?php

declare(strict_types=1);

namespace App\Modules\Forms\Exceptions;

use RuntimeException;

/**
 * Thrown when a field's type change is rejected because the field already has saved values
 * (R19) — changing it would corrupt or invalidate existing data. Surfaced as a validation
 * error on the `type` field by the controller (R-8 — a specific exception, not a generic one).
 */
final class FieldTypeLockedException extends RuntimeException
{
    public function __construct(string $fieldName)
    {
        parent::__construct("The type of \"{$fieldName}\" is locked because it already has saved data.");
    }
}
