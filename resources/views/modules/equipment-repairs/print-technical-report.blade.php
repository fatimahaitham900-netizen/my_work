@php
    $totals = $technicalReport['totals'] ?? [];
    $byBranch = $technicalReport['by_branch'] ?? [];
    $topCategories = $technicalReport['top_categories'] ?? [];
    $findings = $technicalReport['findings'] ?? [];
    $topUnits = array_slice($topEquipment['rows'] ?? [], 0, 15);
@endphp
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
            font-size: 11px;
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
        .header h1 { margin: 0; font-size: 16px; font-weight: 900; }
        .header p { margin: 2px 0 0; font-size: 11px; color: #cbd5e1; font-weight: 700; }
        .kpis {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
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
        .kpi-lbl { font-size: 9.5px; font-weight: 800; color: #475569; }
        .kpi-val { font-size: 14px; font-weight: 900; color: #0f172a; margin-top: 2px; }
        h2 {
            font-size: 13px;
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
            font-size: 10.5px;
        }
        th, td {
            border: 1px solid #94a3b8;
            padding: 4px 6px;
            text-align: center;
        }
        th {
            background: #0f172a;
            color: #ffffff;
            font-weight: 900;
        }
        tr:nth-child(even) td { background: #f8fafc; }
        .finding {
            border: 1px solid #cbd5e1;
            border-right: 4px solid #be123c;
            padding: 6px 10px;
            margin-bottom: 5px;
            border-radius: 4px;
            background: #fff1f2;
        }
        .finding strong { display: block; font-size: 11px; color: #881337; }
        .finding span { font-size: 10px; color: #334155; font-weight: 600; }
        @media print {
            .toolbar { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <span style="font-weight: 800; font-size: 12px;">معاينة التقرير الفني — إصلاح المعدات والسيارات</span>
        <button type="button" class="btn" onclick="window.print()">طباعة التقرير</button>
    </div>

    <div class="header">
        <div>
            <h1>المكتب التنفيذي — {{ $title }}</h1>
            <p>تحليل بيانات الصيانة والأعطال المتكررة والمعدات الأكثر عطلاً</p>
        </div>
        <div style="text-align: left; font-size: 11px; font-weight: 800;">
            <div>التاريخ: {{ now()->format('Y-m-d') }}</div>
            <div>الفترة: {{ ! empty($filters['report_month']) ? \App\Models\EquipmentRepair::monthLabel((string) $filters['report_month']) : 'أكتوبر + نوفمبر 2026' }}</div>
        </div>
    </div>

    <div class="kpis">
        <div class="kpi"><div class="kpi-lbl">إجمالي السجلات</div><div class="kpi-val">{{ number_format((int) ($totals['total_count'] ?? 0)) }}</div></div>
        <div class="kpi"><div class="kpi-lbl">أعطال فعلية</div><div class="kpi-val">{{ number_format((int) ($totals['actual_repairs'] ?? 0)) }}</div></div>
        <div class="kpi"><div class="kpi-lbl">معدات مخدومة</div><div class="kpi-val">{{ number_format((int) ($totals['unique_units'] ?? 0)) }}</div></div>
        <div class="kpi"><div class="kpi-lbl">معدات متكررة</div><div class="kpi-val" style="color:#be123c">{{ number_format((int) ($totals['repeated_units'] ?? 0)) }}</div></div>
        <div class="kpi"><div class="kpi-lbl">إجمالي التكلفة</div><div class="kpi-val" style="color:#047857">{{ number_format((float) ($totals['total_cost'] ?? 0), 0) }} ر.س</div></div>
    </div>

    <h2>أولاً: الاستنتاجات والتوصيات الفنية</h2>
    @foreach ($findings as $f)
        <div class="finding">
            <strong>{{ $f['title'] }}</strong>
            <span>{{ $f['detail'] }}</span>
        </div>
    @endforeach

    <h2>ثانياً: المعدات والسيارات الأكثر عطلاً (أعلى 15 وحدة)</h2>
    <table>
        <thead>
            <tr>
                <th>م</th>
                <th>الكود</th>
                <th>النوع</th>
                <th>الفرع</th>
                <th>عدد الأعطال</th>
                <th>العطل الأبرز</th>
                <th>إجمالي التكلفة (ر.س)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($topUnits as $unit)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td style="font-family: monospace; font-weight: 900;" dir="ltr">{{ $unit['equipment_code'] }}</td>
                    <td>{{ $unit['vehicle_type'] }}</td>
                    <td>{{ $unit['branch'] }}</td>
                    <td style="font-weight: 900; color: #be123c;">{{ $unit['repairs_count'] }}×</td>
                    <td>{{ $unit['top_category'] }}</td>
                    <td style="font-weight: 900;">{{ number_format((float) $unit['total_cost'], 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>ثالثاً: الأعطال المتكررة وتكاليف الفروع</h2>
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
        <table>
            <thead>
                <tr>
                    <th>التصنيف الفني</th>
                    <th>العدد</th>
                    <th>النسبة</th>
                    <th>التكلفة</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($topCategories as $cat)
                    <tr>
                        <td style="text-align: right; font-weight: 800;">{{ $cat['category'] }}</td>
                        <td>{{ number_format((int) $cat['count']) }}</td>
                        <td>{{ number_format((float) $cat['count_pct'], 1) }}%</td>
                        <td>{{ number_format((float) $cat['total_cost'], 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table>
            <thead>
                <tr>
                    <th>الفرع</th>
                    <th>البلاغات</th>
                    <th>المعدات</th>
                    <th>التكلفة (ر.س)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($byBranch as $br)
                    <tr>
                        <td style="text-align: right; font-weight: 800;">{{ $br['branch'] }}</td>
                        <td>{{ number_format((int) $br['count']) }}</td>
                        <td>{{ number_format((int) $br['unique_units']) }}</td>
                        <td>{{ number_format((float) $br['total_cost'], 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</body>
</html>

