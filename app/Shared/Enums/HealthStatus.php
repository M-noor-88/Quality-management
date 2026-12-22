<?php

declare(strict_types=1);

namespace App\Shared\Enums;

/**
 * Overall result of the /health probe. Kept type-safe rather than as a
 * magic string (R-8).
 */
enum HealthStatus: string
{
    case Ok = 'ok';
    case Degraded = 'degraded';
}
