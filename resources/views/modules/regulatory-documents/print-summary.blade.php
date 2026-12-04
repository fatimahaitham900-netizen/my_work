@php
    $rowCount = count($summary['rows'] ?? []);
    $isDense = $rowCount > 14;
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
            font-size: {{ $isDense ? '14px' : '16.5px' }};
        }

        thead tr {
            height: {{ $isDense ? '42px' : '50px' }};
        }

        thead th {
            background: #e0f2fe;
            color: #0f172a;
            font-size: {{ $isDense ? '14px' : '16px' }};
            font-weight: 900;
            padding: {{ $isDense ? '6px 8px' : '10px 10px' }};
            border: 1.5px solid #0f172a;
            border-bottom: 2px solid #0f172a;
        }

        thead th.th-inspection {
            background: #ffe4e6;
            color: #9f1239;
        }

        thead th.th-registration {
            background: #f3e8ff;
            color: #581c87;
        }

        thead th.th-operating {
            background: #fef3c7;
            color: #78350f;
        }

        thead th.th-total {
            background: #cbd5e1;
            color: #0f172a;
        }

        tbody td {
            border: 1.5px solid #334155;
            padding: {{ $isDense ? '5px 8px' : '10px 10px' }};
            font-weight: 800;
            line-height: 1.25;
        }

        tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .col-index {
            width: 52px;
            background: #f1f5f9;
            font-weight: 900;
        }

        .col-label {
            text-align: right;
            padding-right: 16px;
            font-weight: 900;
            font-size: {{ $isDense ? '14.5px' : '17px' }};
        }

        .num-inspection {
            color: #be123c;
            font-size: {{ $isDense ? '15px' : '18px' }};
            font-weight: 900;
        }

        .num-registration {
            color: #6b21a8;
            font-size: {{ $isDense ? '15px' : '18px' }};
            font-weight: 900;
        }

        .num-operating {
            color: #92400e;
            font-size: {{ $isDense ? '15px' : '18px' }};
            font-weight: 900;
        }

        .col-total-td {
            background: #f1f5f9;
            color: #0f172a;
            font-weight: 900;
            font-size: {{ $isDense ? '15.5px' : '18.5px' }};
        }

        tfoot {
            display: table-row-group;
        }

        tfoot tr {
            height: {{ $isDense ? '44px' : '52px' }};
        }

        tfoot td {
            background: #e0f2fe;
            color: #0f172a;
            font-size: {{ $isDense ? '15px' : '18px' }};
            font-weight: 900;
            padding: {{ $isDense ? '8px 8px' : '10px 10px' }};
            border: 1.5px solid #0f172a;
            border-top: 2px solid #0f172a;
        }

        tfoot .grand-total {
            background: #0f172a !important;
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
                <div>إجمالي الأوراق المنتهية: {{ number_format((int) ($summary['totals']['total'] ?? 0)) }}</div>
            </div>
        </div>

        <table id="a4-table">
            <thead>
                <tr>
                    <th class="col-index">م</th>
                    <th class="col-label">نوع المعدة</th>
                    <th class="th-inspection">فحص منتهي</th>
                    <th class="th-registration">استمارات منتهية</th>
                    <th class="th-operating">كروت منتهية</th>
                    <th class="th-total">الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($summary['rows'] ?? [] as $index => $row)
                    <tr>
                        <td class="col-index">{{ $index + 1 }}</td>
                        <td class="col-label">{{ $row['equipment_type'] }}</td>
                        <td class="num-inspection">{{ $row['expired_inspection'] > 0 ? number_format((int) $row['expired_inspection']) : '' }}</td>
                        <td class="num-registration">{{ $row['expired_registration'] > 0 ? number_format((int) $row['expired_registration']) : '' }}</td>
                        <td class="num-operating">{{ $row['expired_operating_card'] > 0 ? number_format((int) $row['expired_operating_card']) : '' }}</td>
                        <td class="col-total-td">{{ number_format((int) $row['total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2">الإجمالي</td>
                    <td class="num-inspection">{{ ($summary['totals']['expired_inspection'] ?? 0) > 0 ? number_format((int) $summary['totals']['expired_inspection']) : '' }}</td>
                    <td class="num-registration">{{ ($summary['totals']['expired_registration'] ?? 0) > 0 ? number_format((int) $summary['totals']['expired_registration']) : '' }}</td>
                    <td class="num-operating">{{ ($summary['totals']['expired_operating_card'] ?? 0) > 0 ? number_format((int) $summary['totals']['expired_operating_card']) : '' }}</td>
                    <td class="grand-total">{{ number_format((int) ($summary['totals']['total'] ?? 0)) }}</td>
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

