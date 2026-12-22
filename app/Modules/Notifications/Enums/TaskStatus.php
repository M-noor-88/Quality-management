<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Enums;

/**
 * Task lifecycle (native `task_status` enum, ERD §3): a generated task starts `pending`, may be
 * picked up (`in_progress`), and is `done` when completed. The partial index and "My Pending Tasks"
 * treat anything other than `done` as open.
 */
enum TaskStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Done = 'done';

    public function isDone(): bool
    {
        return $this === self::Done;
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::InProgress => 'In Progress',
            self::Done => 'Done',
        };
    }
}
