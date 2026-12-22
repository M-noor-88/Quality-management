<?php

declare(strict_types=1);

namespace App\Modules\Findings\Enums;

/**
 * Corrective-action (CAPA) status (native `action_status` enum, ERD §3). The CAPA is created
 * `open`, marked `implemented` when the fix is done, and `verified` when the single approver
 * verifies it during Approve & Close (D4).
 */
enum ActionStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Implemented = 'implemented';
    case Verified = 'verified';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In Progress',
            self::Implemented => 'Implemented',
            self::Verified => 'Verified',
            self::Closed => 'Closed',
        };
    }
}
