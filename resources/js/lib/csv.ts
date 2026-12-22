/**
 * Client-side CSV export for the archetype-B tables.
 *
 * It exports exactly the rows the table is showing — filtered and sorted — because that is what
 * the reader just built and expects to take away. A server-side export would be a different
 * feature with different scoping rules.
 */

/** UTF-8 byte-order mark — without it Excel reads the file as the local codepage. */
const BOM = String.fromCharCode(0xfeff);

function cell(value: string): string {
    return `"${value.replace(/"/g, '""')}"`;
}

/** Builds the file from a header row plus body rows and hands it to the browser to save. */
export function downloadCsv(filename: string, header: string[], rows: string[][]): void {
    const csv = [header, ...rows].map((line) => line.map(cell).join(',')).join('\r\n');
    const url = URL.createObjectURL(new Blob([BOM, csv], { type: 'text/csv;charset=utf-8' }));

    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    link.click();

    URL.revokeObjectURL(url);
}
