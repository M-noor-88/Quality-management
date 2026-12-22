<?php

declare(strict_types=1);

namespace App\Modules\Structure\Enums;

/**
 * The live compliance state of an activity schedule, derived (never stored) from its current cycle:
 * `overdue` = the deadline has passed with no record for the cycle; `due_soon` = within the reminder
 * lead window and still not recorded; `on_track` = recorded, or not yet in the reminder window. Drives
 * both the daily reminder job (what to send) and the dashboard compliance card (how to bucket).
 */
enum ScheduleState: string
{
    case OnTrack = 'on_track';
    case DueSoon = 'due_soon';
    case Overdue = 'overdue';
}
