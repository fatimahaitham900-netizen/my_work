<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — طباعة A4</title>
    <style>
        @page { size: A4 portrait; margin: 8mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        body {
            margin: 0;
            padding: 0;
            font-family: 'IBM Plex Sans Arabic', 'Segoe UI', Tahoma, Arial, sans-serif;
            color: #0f172a;
            background: #ffffff;
            font-size: 10.5px;
        }
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 14px;
            margin-bottom: 10px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
        }
        .btn {
            border: none;
            background: #0f172a;
            color: #ffffff;
            padding: 7px 16px;
            border-radius: 6px;
            font-weight: 800;
            cursor: pointer;
        }
        .header {
            background: #0f172a;
            color: #ffffff;
            padding: 12px 16px;
            border-radius: 8px 8px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h1 { margin: 0; font-size: 15px; font-weight: 900; }
        .header p { margin: 2px 0 0; font-size: 10.5px; color: #cbd5e1; font-weight: 700; }
        .kpis {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 6px;
            padding: 8px;
            background: #f8fafc;
            border: 1.5px solid #0f172a;
            border-top: none;
            margin-bottom: 10px;
        }
        .kpi {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 5px;
            text-align: center;
        }
        .kpi-lbl { font-size: 9px; font-weight: 800; color: #475569; }
        .kpi-val { font-size: 14px; font-weight: 900; color: #0f172a; margin-top: 2px; }
        h2 {
            font-size: 12px;
            font-weight: 900;
            margin: 10px 0 5px;
            padding: 4px 8px;
            background: #e2e8f0;
            border-right: 4px solid #0f172a;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 9.5px;
        }
        th, td {
            border: 1px solid #94a3b8;
            padding: 4px 5px;
            text-align: center;
        }
        th {
            background: #0f172a;
            color: #ffffff;
            font-weight: 900;
        }
        tr:nth-child(even) td { background: #f8fafc; }
        @media print {
            .toolbar { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <span style="font-weight: 800; font-size: 12px;">معاينة تقرير عمرات المكائن وتوضيب الجيرات — A4</span>
        <button type="button" class="btn" onclick="window.print()">طباعة التقرير</button>
    </div>

    <div class="header">
        <div>
            <h1>المكتب التنفيذي — {{ $title }}</h1>
            <p>رصد الأعطال الثقيلة وعمرات المكائن والمحركات وتوضيب الجيرات (الورش القائمة وسجل أكتوبر ونوفمبر 2026)</p>
        </div>
        <div style="text-align: left; font-size: 10.5px; font-weight: 800;">
            <div>التاريخ: {{ now()->format('Y-m-d') }}</div>
            <div>الإجمالي: {{ number_format((int) ($kpis['total'] ?? 0)) }} عملية</div>
        </div>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="kpi-lbl">إجمالي الأعطال الثقيلة</div><div class="kpi-val">{{ number_format((int) ($kpis['total'] ?? 0)) }}</div></div>
        <div class="kpi"><div class="kpi-lbl">عمرات المكائن والمحركات</div><div class="kpi-val" style="color:#be123c">{{ number_format((int) ($kpis['engine_count'] ?? 0)) }}</div></div>
        <div class="kpi"><div class="kpi-lbl">عمرات وتوضيب الجيرات</div><div class="kpi-val" style="color:#b45309">{{ number_format((int) ($kpis['gearbox_count'] ?? 0)) }}</div></div>
        <div class="kpi"><div class="kpi-lbl">متوقفة بالورش حالياً</div><div class="kpi-val" style="color:#be123c">{{ number_format((int) ($kpis['workshop_count'] ?? 0)) }}</div></div>
    </div>

    <h2>أولاً: ملخص العمرات حسب التصنيف</h2>
    <table>
        <thead>
            <tr>
                <th>التصنيف</th>
                <th>متوقفة بالورشة</th>
                <th>منفذة (أكتوبر)</th>
                <th>منفذة (نوفمبر)</th>
                <th>الإجمالي</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($summary['by_category'] ?? [] as $row)
                <tr>
                    <td style="text-align:right; font-weight:800;">{{ $row['category'] }}</td>
                    <td style="color:#be123c; font-weight:900;">{{ $row['workshop_count'] }}</td>
                    <td>{{ $row['oct_count'] }}</td>
                    <td>{{ $row['nov_count'] }}</td>
                    <td style="font-weight:900;">{{ $row['total_count'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>ثانياً: السجل التفصيلي للعمرات والأعطال الثقيلة</h2>
    <table>
        <thead>
            <tr>
                <th>م</th>
                <th>الحالة / المصدر</th>
                <th>الكود</th>
                <th>النوع</th>
                <th>الورشة / الفرع</th>
                <th>التاريخ</th>
                <th>التصنيف</th>
                <th>تفاصيل العطل / العمرة</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($records as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td style="font-weight:800;">{{ $row['source_label'] }}</td>
                    <td style="font-family:monospace; font-weight:900;" dir="ltr">{{ $row['equipment_code'] }}</td>
                    <td>{{ $row['vehicle_type'] }}</td>
                    <td>{{ $row['workshop'] }}</td>
                    <td>{{ $row['date'] }}{{ $row['downtime_days'] !== null ? ' ('.$row['downtime_days'].' يوم)' : '' }}</td>
                    <td style="font-weight:800;">{{ $row['category'] }}</td>
                    <td style="text-align:right;">{{ $row['description'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>

