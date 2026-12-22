<?php

declare(strict_types=1);

namespace App\Modules\Reports\Reports;

use App\Modules\Reports\Support\ReportFilters;

/**
 * A structured register (Sprint 18). Each implementation is **read-only** and **department-scoped**
 * for the viewer (constructed with the allowed department ids, or `null` for an admin who sees all —
 * R-4/AC-6). `columns()` and the cells of every `rows()` entry are positionally aligned, so the same
 * payload drives the on-screen table, the streamed CSV and the branded PDF without reshaping.
 */
interface Report
{
    /**
     * @return list<string>
     */
    public function columns(): array;

    /**
     * @return list<list<string|int|float|null>>
     */
    public function rows(ReportFilters $filters): array;
}
