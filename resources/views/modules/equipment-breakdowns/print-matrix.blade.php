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
            margin: 4mm;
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
            padding: 8px 10px;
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
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
        }

        .report-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: {{ $isDense ? '10px 18px' : '14px 20px' }};
            background: #0f172a;
            color: #ffffff;
            border: 2px solid #0f172a;
            border-bottom: none;
            border-radius: 8px 8px 0 0;
        }

        .report-header h1 {
            margin: 0;
            font-size: {{ $isDense ? '18px' : '22px' }};
            font-weight: 900;
            line-height: 1.25;
        }

        .report-header p {
            margin: 3px 0 0;
            font-size: {{ $isDense ? '12px' : '14px' }};
            color: #cbd5e1;
            font-weight: 700;
        }

        .report-meta {
            text-align: left;
            font-size: {{ $isDense ? '13px' : '15px' }};
            font-weight: 800;
            line-height: 1.5;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid #0f172a;
            text-align: center;
            font-size: {{ $isDense ? '13.5px' : '16px' }};
        }

        thead tr {
            height: {{ $isDense ? '40px' : '48px' }};
        }

        thead th {
            background: #e0f2fe;
            color: #0f172a;
            font-size: {{ $isDense ? '13px' : '15px' }};
            font-weight: 900;
            padding: {{ $isDense ? '6px 6px' : '10px 8px' }};
            border: 1.5px solid #0f172a;
            border-bottom: 2px solid #0f172a;
        }

        tbody td {
            border: 1.5px solid #334155;
            padding: {{ $isDense ? '4px 6px' : '10px 8px' }};
            font-weight: 800;
            line-height: 1.2;
        }

        tbody td.num-cell {
            font-size: {{ $isDense ? '14.5px' : '18px' }};
            font-weight: 900;
            color: #1d4ed8;
        }

        tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .col-label {
            text-align: right;
            padding-right: 12px;
            white-space: nowrap;
            font-weight: 900;
            font-size: {{ $isDense ? '13.5px' : '16px' }};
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
            font-size: {{ $isDense ? '14.5px' : '18px' }};
        }

        .col-pct-td {
            background: #f0fdf4;
            color: #14532d;
            font-weight: 900;
            font-size: {{ $isDense ? '13.5px' : '16px' }};
        }

        tfoot {
            display: table-row-group;
        }

        tfoot tr {
            height: {{ $isDense ? '42px' : '50px' }};
        }

        tfoot td {
            background: #e0f2fe;
            color: #0f172a;
            font-size: {{ $isDense ? '14.5px' : '17.5px' }};
            font-weight: 900;
            padding: {{ $isDense ? '7px 6px' : '10px 8px' }};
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
                width: 100%;
                height: 197mm;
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
    <div id="a4-sheet" class="page-sheet">
        <div class="print-toolbar">
            <span style="font-size: 13px; font-weight: 800; color: #334155;">معاينة طباعة A4 بصفحة واحدة كاملة</span>
            <button type="button" class="print-btn" onclick="fitToSingleA4Page(); window.print();">طباعة A4 الآن</button>
        </div>

        <div id="a4-header" class="report-header">
            <div>
                <h1>المكتب التنفيذي — {{ $title }}</h1>
                <p>متابعة مؤشرات إدارة المعدات • تقرير معتمد وجاهز للطباعة</p>
            </div>
            <div class="report-meta">
                <div>التاريخ: {{ now()->format('Y-m-d') }}</div>
                <div>إجمالي المعدات: {{ number_format((int) $matrix['grand_total']) }}</div>
            </div>
        </div>

        <table id="a4-table">
            <thead>
                <tr>
                    <th style="width: 38px;">م</th>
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
                        <td style="font-weight: 900;">{{ $index + 1 }}</td>
                        <td class="col-label">{{ $row['label'] }}</td>
                        @foreach ($matrix['workshops'] as $workshop)
                            @php $cellCount = (int) ($row['counts'][$workshop] ?? 0); @endphp
                            <td class="num-cell">{{ $cellCount > 0 ? $cellCount : '' }}</td>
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
            const header = document.getElementById('a4-header');
            const table = document.getElementById('a4-table');
            if (!sheet || !header || !table || window.innerWidth < 400) return;

            sheet.style.zoom = '1';
            table.style.height = 'auto';

            // A4 landscape (210mm x 297mm) with 4mm margins = 202mm (~763px) height.
            // Target 742px (~196.3mm) to fill the entire A4 sheet safely on 1 page.
            const targetSheetHeight = 742;
            const headerH = header.offsetHeight;
            const targetTableHeight = Math.max(360, targetSheetHeight - headerH);
            const naturalTableHeight = table.offsetHeight;

            if (naturalTableHeight < targetTableHeight) {
                table.style.height = targetTableHeight + 'px';
            } else if (naturalTableHeight > targetTableHeight) {
                const ratio = Math.max(0.68, Math.floor((targetTableHeight / naturalTableHeight) * 100) / 100);
                sheet.style.zoom = String(ratio);
            }
        }
        window.addEventListener('beforeprint', fitToSingleA4Page);
        window.addEventListener('DOMContentLoaded', fitToSingleA4Page);
    </script>
</body>
</html>
