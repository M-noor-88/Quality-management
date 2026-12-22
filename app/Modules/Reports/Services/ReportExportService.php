<?php

declare(strict_types=1);

namespace App\Modules\Reports\Services;

use App\Modules\SetupWizard\Models\Settings;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mpdf\Mpdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Turns a register's columns + rows into a downloadable file (Sprint 18). Two lazy/server-side paths,
 * neither touching the initial JS bundle (R-6): a **branded PDF** rendered from a Blade template with
 * the org logo (when one is set) + generated-at + the active filter summary, and a **streamed CSV**
 * (zero-dep, opens in Excel). The same `(columns, rows)` payload feeds both, so the on-screen table
 * and the export never drift.
 *
 * The PDF engine is **mPDF**, not dompdf: QMS's registers carry Arabic data (finding titles, owner
 * names) and dompdf has no complex-text shaping, so it renders Arabic as disconnected, reversed
 * glyphs. mPDF shapes Arabic and mixes LTR/RTL runs per cell (`autoScriptToLang` + `autoArabic`),
 * which is exactly the mixed English-label / Arabic-content layout these reports need.
 */
final class ReportExportService
{
    /**
     * @param  list<string>  $columns
     * @param  list<list<string|int|float|null>>  $rows
     * @param  list<string>  $filterSummary  human-readable active filters for the PDF header
     */
    public function pdf(string $title, array $columns, array $rows, array $filterSummary): Response
    {
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 9,
            'margin_bottom' => 14,
            'tempDir' => storage_path('app/mpdf'),
            // Shape Arabic and auto-detect the direction of each text run so English column
            // headers stay LTR while Arabic cell values join correctly and flow RTL.
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'autoArabic' => true,
        ]);

        $mpdf->WriteHTML($this->html($title, $columns, $rows, $filterSummary));

        return new Response($mpdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->filename($title, 'pdf').'"',
        ]);
    }

    /**
     * The PDF's underlying HTML — branding included. Separated so it can be asserted directly in a
     * test (the rendered PDF is an opaque binary).
     *
     * @param  list<string>  $columns
     * @param  list<list<string|int|float|null>>  $rows
     * @param  list<string>  $filterSummary
     */
    public function html(string $title, array $columns, array $rows, array $filterSummary): string
    {
        return view('reports.pdf', $this->viewData($title, $columns, $rows, $filterSummary))->render();
    }

    /**
     * @param  list<string>  $columns
     * @param  list<list<string|int|float|null>>  $rows
     */
    public function csv(string $title, array $columns, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($columns, $rows): void {
            $handle = fopen('php://output', 'wb');
            fputcsv($handle, $columns);
            foreach ($rows as $row) {
                fputcsv($handle, array_map(static fn (string|int|float|null $cell): string => (string) ($cell ?? ''), $row));
            }
            fclose($handle);
        }, $this->filename($title, 'csv'), ['Content-Type' => 'text/csv']);
    }

    /**
     * @param  list<string>  $columns
     * @param  list<list<string|int|float|null>>  $rows
     * @param  list<string>  $filterSummary
     * @return array<string, mixed>
     */
    private function viewData(string $title, array $columns, array $rows, array $filterSummary): array
    {
        return [
            'title' => $title,
            'columns' => $columns,
            'rows' => $rows,
            'filterSummary' => $filterSummary,
            'orgName' => (string) (tenant('name') ?? 'Organization'),
            'logo' => $this->logoDataUri(),
            'generatedAt' => now()->toDayDateTimeString(),
        ];
    }

    private function filename(string $title, string $extension): string
    {
        $slug = Str::slug($title) ?: 'report';

        return $slug.'-'.now()->format('Y-m-d').'.'.$extension;
    }

    /**
     * The org logo as a base64 data URI for the PDF header, or null when none is set / unreadable.
     * mPDF can't fetch private files, so we embed the bytes (the logo lives on the public disk —
     * ERD §5.A `settings.logo_path`).
     */
    private function logoDataUri(): ?string
    {
        $path = Settings::singleton()->logo_path;
        if ($path === null || $path === '') {
            return null;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return null;
        }

        $mime = $disk->mimeType($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($disk->get($path));
    }
}
