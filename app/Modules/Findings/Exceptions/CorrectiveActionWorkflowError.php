<?php

declare(strict_types=1);

namespace App\Modules\Findings\Exceptions;

use App\Modules\Findings\Enums\FindingStatus;
use RuntimeException;

/**
 * A corrective-action workflow rule was broken (distinct from a finding *status* transition): adding
 * a CAPA once the finding is past in_progress, or re-working a CAPA that's already implemented/
 * verified. The controllers map this to a redirect-back validation error, with an accurate message
 * (unlike reusing the finding-transition exception, which would fabricate a target state).
 */
final class CorrectiveActionWorkflowError extends RuntimeException
{
    public static function cannotAdd(FindingStatus $status): self
    {
        return new self("A corrective action can't be added once the finding is {$status->label()}.");
    }

    public static function notWorkable(): self
    {
        return new self('This corrective action has already been implemented or verified.');
    }
}
