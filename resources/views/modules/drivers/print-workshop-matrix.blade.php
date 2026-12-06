@php
    $wsBranches = $workshopSummary['branches'] ?? [];
    $wsMatrixRows = $workshopSummary['matrix_rows'] ?? [];
    $wsBranchTotals = $workshopSummary['branch_totals'] ?? [];
    $grandTotal = (int) ($workshopSummary['grand_total'] ?? 0);
    $onLeaveTotal = (int) ($workshopSummary['on_leave_total'] ?? 0);
    $rowCount = count($wsMatrixRows);
    $colCount = count($wsBranches);
    $isDense = $rowCount > 15;
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — طباعة A4 أفقية</title>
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
            width: 100%;
            font-family: 'IBM Plex Sans Arabic', 'Segoe UI', Tahoma, Arial, sans-serif;
            background: #ffffff;
            color: #0f172a;
        }

        .page-sheet {
            width: 100%;
            padding: 6px 8px;
            transform-origin: top right;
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
            padding: 12px 18px;
            background: #0f172a;
            color: #ffffff;
            border: 2px solid #0f172a;
            border-bottom: none;
            border-radius: 8px 8px 0 0;
        }

        .report-header h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 900;
            line-height: 1.25;
        }

        .report-header p {
            margin: 3px 0 0;
            font-size: 13px;
            color: #cbd5e1;
            font-weight: 700;
        }

        .report-meta {
            text-align: left;
            font-size: 14px;
            font-weight: 900;
            line-height: 1.5;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid #0f172a;
            text-align: center;
            font-size: {{ $isDense ? '13.5px' : '15px' }};
        }

        thead th {
            background: #1e293b;
            color: #ffffff;
            font-size: {{ $isDense ? '12.5px' : '14px' }};
            font-weight: 900;
            padding: {{ $isDense ? '8px 6px' : '10px 8px' }};
            border: 1.5px solid #0f172a;
            line-height: 1.35;
        }

        thead th.th-leave {
            background: #881337;
            color: #ffe4e6;
        }

        thead th.th-total {
            background: #78350f;
            color: #fef3c7;
        }

        tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        tbody td {
            padding: {{ $isDense ? '7px 6px' : '9px 8px' }};
            border: 1.5px solid #334155;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
        }

        tbody td.col-idx {
            background: #f1f5f9;
            width: 36px;
            font-weight: 900;
        }

        tbody td.col-job {
            text-align: right;
            padding-right: 12px;
            font-weight: 900;
            white-space: nowrap;
        }

        tbody td.col-val-nonzero {
            background: #e0f2fe;
            color: #0c4a6e;
            font-weight: 900;
        }

        tbody td.col-val-zero {
            color: #94a3b8;
        }

        tbody td.col-leave-nonzero {
            background: #ffe4e6;
            color: #9f1239;
            font-weight: 900;
        }

        tbody td.col-total {
            background: #fef3c7;
            color: #78350f;
            font-weight: 900;
        }

        tfoot td {
            background: #0f172a;
            color: #ffffff;
            font-size: {{ $isDense ? '14px' : '15.5px' }};
            font-weight: 900;
            padding: {{ $isDense ? '9px 6px' : '11px 8px' }};
            border: 1.5px solid #0f172a;
            font-variant-numeric: tabular-nums;
        }

        tfoot td.tf-leave {
            background: #9f1239;
            color: #ffffff;
        }

        tfoot td.tf-total {
            background: #b45309;
            color: #ffffff;
        }

        @media print {
            .print-toolbar {
                display: none !important;
            }
            .page-sheet {
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="page-sheet" id="print-sheet">
        <div class="print-toolbar">
            <span style="font-size: 13px; font-weight: 800; color: #334155;">معاينة الطباعة الأفقية (A4 Landscape) — {{ $title }}</span>
            <button type="button" class="print-btn" onclick="window.print()">طباعة A4 أفقية</button>
        </div>

        <div class="report-header">
            <div>
                <h1>{{ $title }}</h1>
                <p>المكتب التنفيذي — نظام متابعة إدارة المعدات | {{ $rowCount }} مهنة × {{ $colCount }} ورشة / فرع</p>
            </div>
            <div class="report-meta">
                <div>إجمالي الكادر: {{ number_format($grandTotal) }} فني</div>
                <div>المجازين: {{ number_format($onLeaveTotal) }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>م</th>
                    <th style="text-align: right; padding-right: 12px;">المهنة</th>
                    @foreach ($wsBranches as $br)
                        <th>{{ $br }}</th>
                    @endforeach
                    <th class="th-leave">المجازين</th>
                    <th class="th-total">الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($wsMatrixRows as $i => $mRow)
                    @php $lv = (int) ($mRow['on_leave'] ?? 0); @endphp
                    <tr>
                        <td class="col-idx">{{ $i + 1 }}</td>
                        <td class="col-job">{{ $mRow['job_title'] }}</td>
                        @foreach ($wsBranches as $br)
                            @php $c = (int) ($mRow['counts'][$br] ?? 0); @endphp
                            <td class="{{ $c > 0 ? 'col-val-nonzero' : 'col-val-zero' }}">
                                {{ $c > 0 ? $c : '—' }}
                            </td>
                        @endforeach
                        <td class="{{ $lv > 0 ? 'col-leave-nonzero' : 'col-val-zero' }}">
                            {{ $lv > 0 ? $lv : '—' }}
                        </td>
                        <td class="col-total">{{ number_format((int) $mRow['total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2">الإجمالي العام</td>
                    @foreach ($wsBranches as $br)
                        <td>{{ number_format((int) ($wsBranchTotals[$br] ?? 0)) }}</td>
                    @endforeach
                    <td class="tf-leave">{{ number_format($onLeaveTotal) }}</td>
                    <td class="tf-total">{{ number_format($grandTotal) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <script>
        function fitToSingleA4Page() {
            const sheet = document.getElementById('print-sheet');
            if (!sheet) return;
            const maxH = 740;
            const maxW = 1090;
            const h = sheet.scrollHeight;
            const w = sheet.scrollWidth;
            const scale = Math.min(1, maxH / h, maxW / w);
            if (scale < 0.99) {
                sheet.style.transform = `scale(${scale.toFixed(3)})`;
                sheet.style.width = `${(100 / scale).toFixed(2)}%`;
            }
        }
        window.addEventListener('load', fitToSingleA4Page);
    </script>
</body>
</html>
