@php
    $rowCount = count($matrix['rows'] ?? []);
    $isDense = $rowCount > 12;
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — طباعة A4</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 5mm;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        html, body {
            margin: 0;
            padding: 0;
            font-family: 'IBM Plex Sans Arabic', 'Segoe UI', Tahoma, Arial, sans-serif;
            background: #ffffff;
            color: #0f172a;
        }

        .page-sheet {
            width: 100%;
            padding: 8px 10px;
            transform-origin: top center;
        }

        .print-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #f8fafc;
        }

        .print-btn {
            border: none;
            border-radius: 8px;
            background: #0f172a;
            color: #ffffff;
            padding: 7px 16px;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
        }

        .report-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: {{ $isDense ? '7px 12px' : '11px 16px' }};
            background: #0f172a;
            color: #ffffff;
            border: 2px solid #0f172a;
            border-bottom: none;
            border-radius: 8px 8px 0 0;
        }

        .report-header h1 {
            margin: 0;
            font-size: {{ $isDense ? '14px' : '17px' }};
            font-weight: 900;
        }

        .report-header p {
            margin: 2px 0 0;
            font-size: {{ $isDense ? '10.5px' : '12px' }};
            color: #cbd5e1;
            font-weight: 700;
        }

        .report-meta {
            text-align: left;
            font-size: {{ $isDense ? '11px' : '12px' }};
            font-weight: 800;
            line-height: 1.45;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid #0f172a;
            text-align: center;
            font-size: {{ $isDense ? '10.5px' : '12px' }};
        }

        thead th {
            background: #e0f2fe;
            color: #0f172a;
            font-size: {{ $isDense ? '10.5px' : '12px' }};
            font-weight: 900;
            padding: {{ $isDense ? '4px 4px' : '7px 6px' }};
            border: 1.5px solid #0f172a;
            border-bottom: 2px solid #0f172a;
        }

        tbody td {
            border: 1.5px solid #334155;
            padding: {{ $isDense ? '3px 4px' : '7px 6px' }};
            font-weight: 800;
            line-height: 1.25;
        }

        tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .col-label {
            text-align: right;
            padding-right: 8px;
            white-space: nowrap;
            font-weight: 900;
        }

        .col-total-th {
            background: #ffe4e6 !important;
            color: #9f1239 !important;
        }

        .col-pct-th {
            background: #dcfce7 !important;
            color: #14532d !important;
        }

        .col-total-td {
            background: #fff1f2;
            color: #9f1239;
            font-weight: 900;
        }

        .col-pct-td {
            background: #f0fdf4;
            color: #14532d;
            font-weight: 900;
        }

        tfoot {
            display: table-row-group;
        }

        tfoot td {
            background: #e0f2fe;
            color: #0f172a;
            font-size: {{ $isDense ? '11px' : '13px' }};
            font-weight: 900;
            padding: {{ $isDense ? '5px 4px' : '8px 6px' }};
            border: 1.5px solid #0f172a;
            border-top: 2px solid #0f172a;
        }

        tfoot .grand-total {
            background: #e11d48 !important;
            color: #ffffff !important;
        }

        tfoot .grand-pct {
            background: #15803d !important;
            color: #ffffff !important;
        }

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
                padding: 0;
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
    <div id="a4-sheet" class="page-sheet">
        <div class="print-toolbar">
            <span style="font-size: 13px; font-weight: 800; color: #334155;">معاينة طباعة A4 بصفحة واحدة فقط</span>
            <button type="button" class="print-btn" onclick="fitToSingleA4Page(); window.print();">طباعة A4 الآن</button>
        </div>

        <div class="report-header">
            <div>
                <h1>المكتب التنفيذي — {{ $title }}</h1>
                <p>متابعة مؤشرات إدارة المعدات • تقرير معتمد وجاهز للطباعة</p>
            </div>
            <div class="report-meta">
                <div>التاريخ: {{ now()->format('Y-m-d') }}</div>
                <div>إجمالي المعدات: {{ number_format((int) $matrix['grand_total']) }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 32px;">م</th>
                    <th class="col-label">{{ $dimension === 'equipment_name' ? 'نوع المعدة' : 'الموقف' }}</th>
                    @foreach ($matrix['workshops'] as $workshop)
                        <th>{{ $workshop }}</th>
                    @endforeach
                    <th class="col-total-th">{{ $dimension === 'equipment_name' ? 'الإجمالي' : 'عدد المعدات' }}</th>
                    <th class="col-pct-th">النسبة من الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($matrix['rows'] as $index => $row)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td class="col-label">{{ $row['label'] }}</td>
                        @foreach ($matrix['workshops'] as $workshop)
                            @php $cellCount = (int) ($row['counts'][$workshop] ?? 0); @endphp
                            <td style="color: #1d4ed8;">{{ $cellCount > 0 ? $cellCount : '' }}</td>
                        @endforeach
                        <td class="col-total-td">{{ $row['total'] }}</td>
                        <td class="col-pct-td">{{ number_format((float) $row['percentage'], 1) }}%</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2">الإجمالي</td>
                    @foreach ($matrix['workshops'] as $workshop)
                        @php $colTotal = (int) ($matrix['column_totals'][$workshop] ?? 0); @endphp
                        <td>{{ $colTotal > 0 ? $colTotal : '' }}</td>
                    @endforeach
                    <td class="grand-total">{{ (int) $matrix['grand_total'] }}</td>
                    <td class="grand-pct">100%</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <script>
        function fitToSingleA4Page() {
            const sheet = document.getElementById('a4-sheet');
            if (!sheet) return;
            sheet.style.zoom = '1';
            // A4 landscape printable height at 96dpi (~200mm = ~756px minus margins)
            const maxPrintHeight = 700;
            const toolbar = sheet.querySelector('.print-toolbar');
            const toolbarH = toolbar ? toolbar.offsetHeight + 12 : 0;
            const contentH = sheet.scrollHeight - toolbarH;
            if (contentH > maxPrintHeight) {
                const ratio = Math.max(0.62, Math.floor((maxPrintHeight / contentH) * 100) / 100);
                sheet.style.zoom = String(ratio);
            }
        }
        window.addEventListener('beforeprint', fitToSingleA4Page);
        window.addEventListener('DOMContentLoaded', fitToSingleA4Page);
    </script>
</body>
</html>
