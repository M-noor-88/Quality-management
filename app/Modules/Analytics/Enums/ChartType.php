<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Enums;

/**
 * The chart kinds a widget can render (native `chart_type` enum, ERD §3). The helper tells the
 * resolver which output shape to build: a KPI is a single latest-period value, line/bar are
 * time-series, pie is a grouped distribution, table is rows.
 */
enum ChartType: string
{
    case Kpi = 'kpi';
    case Line = 'line';
    case Bar = 'bar';
    case Pie = 'pie';
    case Table = 'table';

    /** Line and bar plot a value per period bucket. */
    public function isTimeSeries(): bool
    {
        return in_array($this, [self::Line, self::Bar], true);
    }
}
