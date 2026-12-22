<?php

declare(strict_types=1);

namespace App\Modules\Findings\Enums;

/**
 * Finding severity (native `finding_severity` enum, ERD §3) — drives the SLA due date and the
 * status badge colour (Design §3.2). Major is the most urgent.
 */
enum FindingSeverity: string
{
    case Major = 'major';
    case Minor = 'minor';
    case Info = 'info';

    /** SLA window in days from when the finding is raised (Major 30 / Minor 60 / Info 90). */
    public function slaDays(): int
    {
        return match ($this) {
            self::Major => 30,
            self::Minor => 60,
            self::Info => 90,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Major => 'Major',
            self::Minor => 'Minor',
            self::Info => 'Info',
        };
    }
}
