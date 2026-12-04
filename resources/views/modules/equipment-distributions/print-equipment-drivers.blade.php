@php
    $rows = $equipmentDriversSummary['rows'] ?? [];
    $totals = $equipmentDriversSummary['totals'] ?? [
        'company_total' => 0,
        'company_drivers' => 0,
        'external_drivers' => 0,
        'no_driver_count' => 0,
        'broken_count' => 0,
    ];
    $rowCount = count($rows);
    $isCompact = $rowCount > 26;
    $activeScopeParts = array_filter([
        ! empty($filters['branch']) ? 'الفرع: '.$filters['branch'] : null,
        ! empty($filters['site_location']) ? 'الموقع: '.$filters['site_location'] : null,
        ! empty($filters['equipment_type']) ? 'النوع: '.$filters['equipment_type'] : null,
    ]);
    $scopeLabel = $activeScopeParts !== [] ? implode(' • ', $activeScopeParts) : 'شامل جميع الفروع والمواقع';
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — طباعة A4 عمودي</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 6mm;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            font-family: 'IBM Plex Sans Arabic', 'Segoe UI', Tahoma, Arial, sans-serif;
            background: #ffffff;
            color: #0f172a;
        }
        .page-sheet {
            width: 100%;
            padding: 4px 6px;
            transform-origin: top center;
        }
        .print-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 8px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #f8fafc;
        }
        .print-btn {
            border: none;
            border-radius: 8px;
            background: #0f172a;
            color: #ffffff;
            padding: 8px 18px;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
        }
        .report-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 16px;
            background: #0f172a;
            color: #ffffff;
            border: 2px solid #0f172a;
            border-radius: 8px 8px 0 0;
        }
        .report-header h1 {
            margin: 0;
            font-size: 16px;
            font-weight: 900;
            line-height: 1.3;
        }
        .report-header p {
            margin: 2px 0 0;
            font-size: 11px;
            color: #cbd5e1;
            font-weight: 700;
        }
        .report-meta {
            text-align: left;
            font-size: 11.5px;
            font-weight: 800;
            line-height: 1.45;
            white-space: nowrap;
        }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 6px;
            padding: 8px;
            background: #f8fafc;
            border-right: 2px solid #0f172a;
            border-left: 2px solid #0f172a;
        }
        .kpi-card {
            border: 1.5px solid #cbd5e1;
            border-radius: 6px;
            background: #ffffff;
            padding: 5px 6px;
            text-align: center;
        }
        .kpi-card.c-total { border-color: #0f172a; }
        .kpi-card.c-company { border-color: #059669; background: #ecfdf5; }
        .kpi-card.c-ext { border-color: #0284c7; background: #f0f9ff; }
        .kpi-card.c-nodrv { border-color: #d97706; background: #fffbeb; }
        .kpi-card.c-broken { border-color: #e11d48; background: #fff1f2; }
        .kpi-label {
            font-size: 9.5px;
            font-weight: 800;
            color: #334155;
            line-height: 1.25;
        }
        .kpi-value {
            margin-top: 2px;
            font-size: 15px;
            font-weight: 900;
            color: #0f172a;
        }
        .kpi-card.c-company .kpi-value { color: #047857; }
        .kpi-card.c-ext .kpi-value { color: #0369a1; }
        .kpi-card.c-nodrv .kpi-value { color: #b45309; }
        .kpi-card.c-broken .kpi-value { color: #be123c; }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid #0f172a;
            text-align: center;
            font-size: {{ $isCompact ? '11px' : '12.5px' }};
        }
        th, td {
            border: 1px solid #94a3b8;
            padding: {{ $isCompact ? '4px 6px' : '6px 8px' }};
            vertical-align: middle;
        }
        thead th {
            background: #0f172a;
            color: #ffffff;
            font-weight: 900;
            border-color: #334155;
            border-bottom: 3px solid #475569;
            font-size: {{ $isCompact ? '10.5px' : '11.5px' }};
            line-height: 1.3;
        }
        thead th.th-company { border-bottom-color: #10b981; }
        thead th.th-ext { border-bottom-color: #38bdf8; }
        thead th.th-nodrv { border-bottom-color: #f59e0b; }
        thead th.th-broken { border-bottom-color: #f43f5e; }
        tbody tr:nth-child(even) {
            background: #f8fafc;
        }
        td.col-idx {
            background: #f1f5f9;
            font-weight: 900;
            width: 30px;
        }
        td.col-type {
            text-align: right;
            font-weight: 900;
            padding-right: 10px;
            color: #0f172a;
        }
        td.col-total {
            font-weight: 900;
            background: #f1f5f9;
        }
        td.col-company { font-weight: 900; color: #047857; }
        td.col-ext { font-weight: 900; color: #0369a1; }
        td.col-nodrv { font-weight: 900; color: #b45309; }
        td.col-broken { font-weight: 900; color: #be123c; }
        tfoot td {
            background: #0f172a;
            color: #ffffff;
            font-weight: 900;
            border-top: 2px solid #0f172a;
            border-color: #334155;
            padding: 7px 6px;
            font-size: 12.5px;
        }
        tfoot td.ft-company { background: #065f46; }
        tfoot td.ft-ext { background: #075985; }
        tfoot td.ft-nodrv { background: #b45309; }
        tfoot td.ft-broken { background: #9f1239; }

        @media print {
            html, body {
                width: 100%;
                height: 100%;
                overflow: hidden;
            }
            .print-toolbar {
                display: none !important;
            }
            .page-sheet {
                width: 100%;
                padding: 0;
                margin: 0;
                page-break-inside: avoid;
                break-inside: avoid;
            }
            table, tr, td, th {
                page-break-inside: avoid;
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div id="a4-portrait-sheet" class="page-sheet">
        <div class="print-toolbar">
            <span style="font-size: 13px; font-weight: 800; color: #334155;">معاينة طباعة A4 عمودي منسقة وجاهزة</span>
            <button type="button" class="print-btn" onclick="fitToA4Portrait(); window.print();">طباعة A4 عمودي الآن</button>
        </div>

        <div id="a4-portrait-header" class="report-header">
            <div>
                <h1>المكتب التنفيذي — {{ $title }}</h1>
                <p>{{ $scopeLabel }} • {{ number_format($rowCount) }} نوع معدة</p>
            </div>
            <div class="report-meta">
                <div>التاريخ: {{ now()->format('Y-m-d') }}</div>
                <div>إجمالي المعدات: {{ number_format((int) $totals['company_total']) }}</div>
            </div>
        </div>

        <div id="a4-portrait-kpis" class="kpi-grid">
            <div class="kpi-card c-total">
                <div class="kpi-label">إجمالي المعدات</div>
                <div class="kpi-value">{{ number_format((int) $totals['company_total']) }}</div>
            </div>
            <div class="kpi-card c-company">
                <div class="kpi-label">سائقين كفالة الشركة</div>
                <div class="kpi-value">{{ number_format((int) $totals['company_drivers']) }}</div>
            </div>
            <div class="kpi-card c-ext">
                <div class="kpi-label">سائقين عمالة خارجية</div>
                <div class="kpi-value">{{ number_format((int) $totals['external_drivers']) }}</div>
            </div>
            <div class="kpi-card c-nodrv">
                <div class="kpi-label">معدات بدون سائق</div>
                <div class="kpi-value">{{ number_format((int) $totals['no_driver_count']) }}</div>
            </div>
            <div class="kpi-card c-broken">
                <div class="kpi-label">المعدات المتعطلة</div>
                <div class="kpi-value">{{ number_format((int) $totals['broken_count']) }}</div>
            </div>
        </div>

        <table id="a4-portrait-table">
            <thead>
                <tr>
                    <th style="width: 30px;">م</th>
                    <th style="text-align: right; padding-right: 10px;">نوع المعدة</th>
                    <th>إجمالي الشركة</th>
                    <th class="th-company">سائقين كفالة الشركة</th>
                    <th class="th-ext">سائقين عمالة خارجية</th>
                    <th class="th-nodrv">معدات بدون سائق</th>
                    <th class="th-broken">المعدات المتعطلة</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="col-idx">{{ $loop->iteration }}</td>
                        <td class="col-type">{{ $row['type'] }}</td>
                        <td class="col-total">{{ number_format((int) $row['company_total']) }}</td>
                        <td class="col-company">{{ (int) $row['company_drivers'] > 0 ? number_format((int) $row['company_drivers']) : '' }}</td>
                        <td class="col-ext">{{ (int) $row['external_drivers'] > 0 ? number_format((int) $row['external_drivers']) : '' }}</td>
                        <td class="col-nodrv">{{ (int) $row['no_driver_count'] > 0 ? number_format((int) $row['no_driver_count']) : '' }}</td>
                        <td class="col-broken">{{ (int) $row['broken_count'] > 0 ? number_format((int) $row['broken_count']) : '' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding: 24px; font-weight: 800;">لا توجد بيانات لعرضها</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2">الإجمالي العام</td>
                    <td>{{ number_format((int) $totals['company_total']) }}</td>
                    <td class="ft-company">{{ number_format((int) $totals['company_drivers']) }}</td>
                    <td class="ft-ext">{{ number_format((int) $totals['external_drivers']) }}</td>
                    <td class="ft-nodrv">{{ number_format((int) $totals['no_driver_count']) }}</td>
                    <td class="ft-broken">{{ number_format((int) $totals['broken_count']) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <script>
        function fitToA4Portrait() {
            const sheet = document.getElementById('a4-portrait-sheet');
            const header = document.getElementById('a4-portrait-header');
            const kpis = document.getElementById('a4-portrait-kpis');
            const table = document.getElementById('a4-portrait-table');
            if (!sheet || !header || !kpis || !table || window.innerWidth < 300) return;

            sheet.style.zoom = '1';

            // A4 portrait (297mm tall x 210mm wide) with 6mm margins => ~285mm (~1077px at 96dpi)
            const maxSheetHeight = 1045;
            const currentTotal = header.offsetHeight + kpis.offsetHeight + table.offsetHeight;

            if (currentTotal > maxSheetHeight) {
                const ratio = Math.max(0.62, Math.floor((maxSheetHeight / currentTotal) * 100) / 100);
                sheet.style.zoom = String(ratio);
            }
        }
        window.addEventListener('beforeprint', fitToA4Portrait);
        window.addEventListener('DOMContentLoaded', fitToA4Portrait);
    </script>
</body>
</html>

