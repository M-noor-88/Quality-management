<?php

declare(strict_types=1);

namespace App\Modules\Findings\Exceptions;

use RuntimeException;

/**
 * A finding can't be closed without at least one piece of evidence on the finding or its corrective
 * actions (R17 — enforced in the application, not the DB). The controller maps this to a
 * redirect-back validation error.
 */
final class EvidenceRequiredToClose extends RuntimeException
{
    public static function make(): self
    {
        return new self('Attach evidence before closing this finding.');
    }
}
