<?php

declare(strict_types=1);

namespace App\Modules\Forms\Enums;

/**
 * The lifecycle of an activity record (native `record_status` enum, ERD §3). Sprint 6 saves
 * everything as `submitted`; `draft` is reserved for a later save-as-draft affordance.
 */
enum RecordStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Submitted',
        };
    }
}
