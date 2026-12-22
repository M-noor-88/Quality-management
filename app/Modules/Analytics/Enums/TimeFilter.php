<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Enums;

/**
 * How records are bucketed along time for a time-series widget (native `time_filter` enum,
 * ERD §3). `all_time` keeps each distinct `period_date` as its own bucket; the others group dates
 * into calendar buckets. The returned expression is a fixed PostgreSQL formatter over the
 * `period_date` column — no user input is interpolated.
 */
enum TimeFilter: string
{
    case AllTime = 'all_time';
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Yearly = 'yearly';

    /**
     * A SQL expression over `period_date` that yields the bucket label (also the sort key, since
     * every format sorts lexicographically in chronological order).
     */
    public function bucketExpression(string $column = 'period_date'): string
    {
        return match ($this) {
            self::AllTime => "to_char({$column}, 'YYYY-MM-DD')",
            self::Monthly => "to_char({$column}, 'YYYY-MM')",
            self::Quarterly => "to_char({$column}, 'YYYY') || '-Q' || to_char({$column}, 'Q')",
            self::Yearly => "to_char({$column}, 'YYYY')",
        };
    }

    /** Map an exact period_date (Y-m-d) to its bucket label — the PHP twin of bucketExpression. */
    public function bucketOf(string $periodDate): string
    {
        [$year, $month] = array_map('intval', explode('-', $periodDate));

        return match ($this) {
            self::AllTime => $periodDate,
            self::Monthly => sprintf('%04d-%02d', $year, $month),
            self::Quarterly => sprintf('%04d-Q%d', $year, intdiv($month - 1, 3) + 1),
            self::Yearly => sprintf('%04d', $year),
        };
    }
}
