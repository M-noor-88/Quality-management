import { ChevronDown, Download } from 'lucide-react';

import { Button } from '@/Components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import { reportExportUrl } from '@/lib/reports';
import type { ReportExportFormat, ReportFilters } from '@/types';

interface ExportMenuProps {
    reportKey: string;
    filters: ReportFilters;
    disabled?: boolean;
}

const FORMATS: { format: ReportExportFormat; label: string }[] = [
    { format: 'pdf', label: 'PDF' },
    { format: 'csv', label: 'Excel (CSV)' },
];

/**
 * The Export ▾ menu (Sprint 18). Each item is a plain anchor to the server export endpoint carrying
 * the current filters — the response is a file download (Content-Disposition: attachment), so the
 * browser downloads without leaving the page. The heavy PDF/CSV work is server-side (mPDF / streamed
 * CSV), so nothing here touches the initial bundle (R-6).
 */
export function ExportMenu({ reportKey, filters, disabled = false }: ExportMenuProps) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="outline" size="sm" disabled={disabled}>
                    <Download />
                    Export
                    <ChevronDown />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                {FORMATS.map((f) => (
                    <DropdownMenuItem key={f.format} asChild>
                        <a href={reportExportUrl(reportKey, f.format, filters)}>{f.label}</a>
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
