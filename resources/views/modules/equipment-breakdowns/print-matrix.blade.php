<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — طباعة A4</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            margin: 0;
            padding: 16px;
            font-family: 'IBM Plex Sans Arabic', 'Segoe UI', Tahoma, Arial, sans-serif;
            background: #ffffff;
            color: #0f172a;
        }

        .print-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
            padding: 10px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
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
            padding: 12px 16px;
            background: #0f172a;
            color: #ffffff;
            border: 2px solid #0f172a;
            border-bottom: none;
            border-radius: 10px 10px 0 0;
        }

        .report-header h1 {
            margin: 0;
            font-size: 17px;
            font-weight: 900;
        }

        .report-header p {
            margin: 3px 0 0;
            font-size: 12px;
            color: #cbd5e1;
            font-weight: 700;
        }

        .report-meta {
            text-align: left;
            font-size: 12px;
            font-weight: 800;
            line-height: 1.6;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid #0f172a;
            text-align: center;
            font-size: 12px;
        }

        th, td {
            border: 1.5px solid #334155;
            padding: 7px 6px;
            font-weight: 800;
        }

        thead th {
            background: #e0f2fe;
            color: #0f172a;
            font-size: 12px;
            font-weight: 900;
            border-bottom: 2px solid #0f172a;
        }

        tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .col-label {
            text-align: right;
            padding-right: 10px;
            white-space: nowrap;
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

        tfoot td {
            background: #e0f2fe;
            color: #0f172a;
            font-size: 13px;
            font-weight: 900;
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
            body {
                padding: 0;
            }

            .print-toolbar {
                display: none !important;
            }

            table {
                page-break-inside: auto;
            }

            tr {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <span style="font-size: 13px; font-weight: 800; color: #334155;">معاينة طباعة A4 أفقية جاهزة</span>
        <button type="button" class="print-btn" onclick="window.print()">طباعة A4 الآن</button>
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
                <th style="width: 36px;">م</th>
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
                        <td style="{{ $cellCount > 0 ? 'color: #1d4ed8;' : 'color: #cbd5e1;' }}">
                            {{ $cellCount > 0 ? $cellCount : '—' }}
                        </td>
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
                    <td>{{ (int) ($matrix['column_totals'][$workshop] ?? 0) }}</td>
                @endforeach
                <td class="grand-total">{{ (int) $matrix['grand_total'] }}</td>
                <td class="grand-pct">100%</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
