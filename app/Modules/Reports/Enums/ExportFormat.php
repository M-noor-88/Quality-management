<?php

declare(strict_types=1);

namespace App\Modules\Reports\Enums;

/**
 * The export formats a register supports (Sprint 18, decision C2). Two complementary, lazy/server-side
 * paths so the initial bundle is untouched (R-6): a branded **PDF** (mPDF — pure PHP, no headless
 * Chrome, shapes Arabic/RTL) and a streamed **CSV** (zero-dep, opens directly in Excel). A rich `.xlsx` path
 * (`maatwebsite/excel`) stays deferred until rich formatting is actually required (§16.1 / D5).
 */
enum ExportFormat: string
{
    case Pdf = 'pdf';
    case Csv = 'csv';

    public function contentType(): string
    {
        return match ($this) {
            self::Pdf => 'application/pdf',
            self::Csv => 'text/csv',
        };
    }

    public function extension(): string
    {
        return $this->value;
    }

    public function label(): string
    {
        return match ($this) {
            self::Pdf => 'PDF',
            self::Csv => 'Excel (CSV)',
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
