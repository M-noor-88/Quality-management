<?php

declare(strict_types=1);

namespace App\Modules\Formula\Exceptions;

use RuntimeException;

/**
 * Thrown when saving a formula would introduce a dependency cycle (AC-4) — directly (a formula
 * referencing itself) or transitively (A → B → A). Carries the cycle path as calculated-field
 * ids in traversal order, with the start repeated at the end so it reads as a loop
 * (`[A, B, A]`); the editor renders it as `A → B → A` (R-8).
 */
final class CircularFormulaReference extends RuntimeException
{
    /**
     * @param  list<int>  $cyclePath  calc-field ids forming the loop (start repeated at the end)
     */
    public function __construct(public readonly array $cyclePath)
    {
        parent::__construct('This formula would create a circular reference: '.implode(' → ', $cyclePath).'.');
    }
}
