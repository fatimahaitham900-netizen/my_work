@php
    $driverRows = collect($rows ?? []);
    $isDense = $driverRows->count() > 14;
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
            width: 100%;
            font-family: 'IBM Plex Sans Arabic', 'Segoe UI', Tahoma, Arial, sans-serif;
            background: #ffffff;
            color: #0f172a;
        }
        .page-sheet {
            width: 100%;
            padding: 6px 8px;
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
            padding: 12px 18px;
            background: #0f172a;
            color: #ffffff;
            border: 2px solid #0f172a;
            border-bottom: none;
            border-radius: 8px 8px 0 0;
        }
        .report-header h1 {
            margin: 0;
            font-size: 19px;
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
            font-size: 13px;
            font-weight: 800;
            line-height: 1.5;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid #0f172a;
            text-align: center;
            font-size: {{ $isDense ? '11.5px' : '13px' }};
        }
        th, td {
            border: 1px solid #475569;
            padding: {{ $isDense ? '5px 6px' : '7px 8px' }};
            vertical-align: middle;
        }
        thead th {
            background: #e2e8f0;
            color: #0f172a;
            font-weight: 900;
            border-bottom: 2px solid #0f172a;
        }
        tbody tr:nth-child(even) {
            background: #f8fafc;
        }
        .code-pill {
            font-family: ui-monospace, monospace;
            font-weight: 900;
            direction: ltr;
            display: inline-block;
        }
        .days-cell {
            background: #ffe4e6;
            color: #be123c;
            font-weight: 900;
        }
        @media print {
            .print-toolbar {
                display: none !important;
            }
            .page-sheet {
                padding: 0;
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div id="a4-sheet" class="page-sheet">
        <div class="print-toolbar">
            <span style="font-size: 13px; font-weight: 800; color: #334155;">معاينة طباعة تقرير المعدات المتوقفة المرتبطة بالسائقين</span>
            <button type="button" class="print-btn" onclick="window.print();">طباعة الآن</button>
        </div>

        <div id="a4-header" class="report-header">
            <div>
                <h1>المكتب التنفيذي — {{ $title }}</h1>
                <p>متابعة مؤشرات إدارة المعدات • ربط الأعطال بالسائقين</p>
            </div>
            <div class="report-meta">
                <div>التاريخ: {{ now()->format('Y-m-d') }}</div>
                <div>إجمالي المعدات بسائق: {{ number_format($driverRows->count()) }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 34px;">م</th>
                    <th>كود المعدة</th>
                    <th>الفرع</th>
                    <th>اسم السائق</th>
                    <th>الرقم الوظيفي</th>
                    <th>العطل</th>
                    <th>تاريخ التوقف</th>
                    <th>أيام التوقف</th>
                    <th>رد موقف الورش</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($driverRows as $index => $row)
                    <tr>
                        <td style="font-weight: 900;">{{ $index + 1 }}</td>
                        <td><span class="code-pill">{{ $row['equipment_code'] }}</span></td>
                        <td style="font-weight: 800;">{{ $row['branch'] }}</td>
                        <td style="text-align: right; font-weight: 900;">{{ $row['driver_name'] }}</td>
                        <td><span class="code-pill">{{ $row['employee_id'] }}</span></td>
                        <td style="text-align: right; font-weight: 700;">{{ $row['fault_description'] }}</td>
                        <td style="font-weight: 800;">{{ $row['breakdown_date_display'] }}</td>
                        <td class="days-cell">{{ number_format((int) $row['downtime_days']) }} يوم</td>
                        <td style="font-weight: 900;">{{ $row['workshop_status'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="padding: 24px; font-weight: 800;">لا توجد بيانات مطابقة حالياً</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>

