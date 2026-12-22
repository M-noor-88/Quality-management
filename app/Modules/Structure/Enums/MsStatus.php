<?php

declare(strict_types=1);

namespace App\Modules\Structure\Enums;

/**
 * Management-system lifecycle (native `ms_status` enum, ERD §3). An `archived` standard is
 * retired from the active tree but kept for history; it is never hard-deleted from the UI.
 */
enum MsStatus: string
{
    case Active = 'active';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Archived => 'Archived',
        };
    }
}
