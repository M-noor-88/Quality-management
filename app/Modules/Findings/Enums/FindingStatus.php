<?php

declare(strict_types=1);

namespace App\Modules\Findings\Enums;

/**
 * The finding lifecycle (native `finding_status` enum, ERD §3): the ISO closed loop
 * open → in_progress → pending_verification → closed, with closed → reopened to resume. Only the
 * transitions listed here are legal; the workflow actions enforce them, so an out-of-order move
 * (e.g. closing an `open` finding) is rejected server-side.
 */
enum FindingStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case PendingVerification = 'pending_verification';
    case Closed = 'closed';
    case Reopened = 'reopened';

    /**
     * The statuses this one may move to.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Open => [self::InProgress],
            self::InProgress => [self::PendingVerification],
            self::PendingVerification => [self::Closed],
            self::Closed => [self::Reopened],
            // A reopened finding is worked again, then re-submitted for verification.
            self::Reopened => [self::InProgress, self::PendingVerification],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    public function isClosed(): bool
    {
        return $this === self::Closed;
    }

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In Progress',
            self::PendingVerification => 'Pending Verification',
            self::Closed => 'Closed',
            self::Reopened => 'Reopened',
        };
    }
}
