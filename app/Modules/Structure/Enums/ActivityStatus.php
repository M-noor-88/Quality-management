<?php

declare(strict_types=1);

namespace App\Modules\Structure\Enums;

/**
 * Activity lifecycle (native `activity_status` enum, ERD §3). A `closed` activity stays in
 * the tree but stops accepting new data entry (enforced in later sprints).
 */
enum ActivityStatus: string
{
    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Closed => 'Closed',
        };
    }
}
