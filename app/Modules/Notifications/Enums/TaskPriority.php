<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Enums;

use App\Modules\Findings\Enums\FindingSeverity;

/**
 * Task priority (native `task_priority` enum, ERD §3). A task generated from a finding inherits a
 * priority from the finding's severity (Major → high, Minor → medium, Info → low).
 */
enum TaskPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Medium => 'Medium',
            self::High => 'High',
        };
    }

    public static function fromSeverity(FindingSeverity $severity): self
    {
        return match ($severity) {
            FindingSeverity::Major => self::High,
            FindingSeverity::Minor => self::Medium,
            FindingSeverity::Info => self::Low,
        };
    }
}
