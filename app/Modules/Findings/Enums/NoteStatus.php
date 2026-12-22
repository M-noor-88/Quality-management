<?php

declare(strict_types=1);

namespace App\Modules\Findings\Enums;

/**
 * The lifecycle of an org-level consultation note (native `note_status` enum, ERD §3): `open` when
 * the consultant leaves it, `acknowledged` once an Org Admin/Manager has reviewed and stamped it.
 */
enum NoteStatus: string
{
    case Open = 'open';
    case Acknowledged = 'acknowledged';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Acknowledged => 'Acknowledged',
        };
    }
}
