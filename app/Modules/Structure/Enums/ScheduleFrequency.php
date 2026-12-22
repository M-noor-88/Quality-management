<?php

declare(strict_types=1);

namespace App\Modules\Structure\Enums;

use Illuminate\Support\Carbon;

/**
 * How often a scheduled activity recurs (native `schedule_frequency` enum). Each case knows its own
 * calendar math: the **cycle** a due date falls in (so a data-entry record in that window satisfies
 * it) and how to **advance** to the next deadline. `NoOverflow` keeps month/year steps from spilling
 * (Jan 31 → Feb 28, not Mar 3).
 */
enum ScheduleFrequency: string
{
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Weekly => 'Weekly',
            self::Monthly => 'Monthly',
            self::Quarterly => 'Quarterly',
            self::Yearly => 'Yearly',
        };
    }

    /** The first day of the cycle a due date belongs to. */
    public function cycleStart(Carbon $due): Carbon
    {
        return match ($this) {
            self::Weekly => $due->copy()->startOfWeek(),
            self::Monthly => $due->copy()->startOfMonth(),
            self::Quarterly => $due->copy()->startOfQuarter(),
            self::Yearly => $due->copy()->startOfYear(),
        };
    }

    /** The last day of the cycle a due date belongs to. */
    public function cycleEnd(Carbon $due): Carbon
    {
        return match ($this) {
            self::Weekly => $due->copy()->endOfWeek(),
            self::Monthly => $due->copy()->endOfMonth(),
            self::Quarterly => $due->copy()->endOfQuarter(),
            self::Yearly => $due->copy()->endOfYear(),
        };
    }

    /** The next cycle's due date, one period after the given one. */
    public function advance(Carbon $due): Carbon
    {
        return match ($this) {
            self::Weekly => $due->copy()->addWeek(),
            self::Monthly => $due->copy()->addMonthNoOverflow(),
            self::Quarterly => $due->copy()->addMonthsNoOverflow(3),
            self::Yearly => $due->copy()->addYearNoOverflow(),
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $f): string => $f->value, self::cases());
    }
}
