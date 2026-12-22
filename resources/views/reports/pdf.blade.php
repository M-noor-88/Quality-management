<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        /* mPDF: plain CSS only — no CSS variables / oklch. Brand hexes mirror the design tokens
           (navy --primary 222 47% 20%; orange --brand 24 90% 52%). mPDF shapes Arabic and orders
           mixed LTR/RTL runs per cell automatically (autoScriptToLang + autoArabic). */
        @page { margin: 26px 28px 40px 28px; }

        * { box-sizing: border-box; }

        body {
            font-family: 'Helvetica', 'DejaVu Sans', sans-serif;
            color: #0F1729;
            font-size: 10px;
            margin: 0;
        }

        .header {
            border-bottom: 2px solid #1B294B;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .brand {
            font-size: 16px;
            font-weight: bold;
            color: #1B294B;
            letter-spacing: 0.5px;
        }

        .brand .accent { color: #F36F16; }

        .logo { max-height: 34px; max-width: 150px; margin-bottom: 6px; }

        .org { font-size: 11px; color: #6B7280; margin-top: 2px; }

        .title {
            font-size: 18px;
            font-weight: bold;
            color: #1B294B;
            margin: 12px 0 2px 0;
        }

        .meta { font-size: 9px; color: #6B7280; margin-top: 4px; }

        .filters {
            margin-top: 6px;
            font-size: 9px;
            color: #374151;
        }

        .filters .chip {
            display: inline-block;
            background: #F3F4F6;
            border: 1px solid #E5E7EB;
            border-radius: 9px;
            padding: 2px 7px;
            margin-right: 4px;
        }

        table { width: 100%; border-collapse: collapse; margin-top: 12px; }

        thead { display: table-header-group; }

        th {
            background: #1B294B;
            color: #ffffff;
            text-align: left;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 6px 7px;
        }

        td {
            padding: 5px 7px;
            border-bottom: 1px solid #E5E7EB;
            font-size: 9.5px;
            vertical-align: top;
        }

        tbody tr:nth-child(even) { background: #F9FAFB; }

        .empty {
            margin-top: 24px;
            padding: 24px;
            text-align: center;
            color: #6B7280;
            border: 1px dashed #E5E7EB;
            border-radius: 6px;
        }

        .footer {
            position: fixed;
            bottom: -24px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8px;
            color: #9CA3AF;
        }
    </style>
</head>
<body>
    <div class="footer">{{ $title }} · {{ $orgName }} · Generated {{ $generatedAt }}</div>

    <div class="header">
        @if ($logo)
            <img src="{{ $logo }}" alt="{{ $orgName }}" class="logo">
        @else
            <div class="brand">QMS<span class="accent">.</span></div>
        @endif
        <div class="org">{{ $orgName }}</div>
    </div>

    <div class="title">{{ $title }}</div>
    <div class="meta">Generated {{ $generatedAt }} · {{ count($rows) }} {{ count($rows) === 1 ? 'row' : 'rows' }}</div>

    @if (count($filterSummary) > 0)
        <div class="filters">
            @foreach ($filterSummary as $chip)
                <span class="chip">{{ $chip }}</span>
            @endforeach
        </div>
    @endif

    @if (count($rows) === 0)
        <div class="empty">No records match the selected filters.</div>
    @else
        <table>
            <thead>
                <tr>
                    @foreach ($columns as $column)
                        <th>{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td>{{ $cell === null || $cell === '' ? '—' : $cell }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
