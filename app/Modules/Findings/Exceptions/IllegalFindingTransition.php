<?php

declare(strict_types=1);

namespace App\Modules\Findings\Exceptions;

use App\Modules\Findings\Enums\FindingStatus;
use RuntimeException;

/**
 * A finding workflow action was attempted from a status that doesn't allow it (e.g. closing an
 * `open` finding). The controller maps this to a redirect-back validation error so the lifecycle
 * stays legal even if a stale UI sends a bad transition.
 */
final class IllegalFindingTransition extends RuntimeException
{
    public static function make(FindingStatus $from, FindingStatus $to): self
    {
        return new self("A finding cannot move from {$from->value} to {$to->value}.");
    }
}
