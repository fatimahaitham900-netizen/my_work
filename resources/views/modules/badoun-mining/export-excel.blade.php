<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Tahoma, Arial, sans-serif; direction: rtl; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 18px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: right; font-size: 12px; }
        .main-title { background: #0c4a6e; color: #ffffff; font-size: 16px; font-weight: bold; text-align: center; padding: 10px; }
        .unit-title { background: #1e3a8a; color: #ffffff; font-size: 13px; font-weight: bold; }
        .col-head { background: #e8f1fb; color: #0f172a; font-weight: bold; }
        .center { text-align: center; }
        .danger { color: #b91c1c; font-weight: bold; }
        .ok { color: #047857; font-weight: bold; }
    </style>
</head>
<body>
    <table>
        <tr>
            <th colspan="8" class="main-title">
                تقرير معدات شركة بادون للتعدين (الكسارات والخلاطات ووحدات الإنتاج) — {{ now()->format('Y-m-d') }}
            </th>
        </tr>
        <tr>
            <td colspan="8" class="center">
                الوحدات الإنتاجية: <strong>{{ $summary['total_units'] }}</strong> |
                إجمالي المعدات: <strong>{{ $summary['total_equipment'] }}</strong> |
                عاملة: <strong>{{ $summary['working'] }}</strong> |
                متعطلة بالورش: <strong>{{ $summary['workshop'] }}</strong> |
                سائقين مرتبطين: <strong>{{ $summary['with_driver'] }}</strong> |
                بدون سائق: <strong>{{ $summary['without_driver'] }}</strong> |
                الجاهزية: <strong>{{ $summary['readiness'] }}%</strong>
            </td>
        </tr>
    </table>

    @foreach ($groupedUnits as $unitGroup)
        @php
            $meta = $unitGroup['meta'];
            $rows = $unitGroup['rows'];
        @endphp
        <table>
            <thead>
                <tr>
                    <th colspan="8" class="unit-title">
                        {{ $meta['name'] }} — فرع {{ $meta['branch'] }} ({{ $meta['category'] }}) |
                        المعدات: {{ count($rows) }} | عاملة: {{ $meta['working'] }} | بالورشة: {{ $meta['workshop'] }} | الجاهزية: {{ $meta['readiness'] }}%
                    </th>
                </tr>
                <tr class="col-head">
                    <th class="center">م</th>
                    <th class="center">كود المعدة</th>
                    <th>نوع المعدة</th>
                    <th class="center">حالة التشغيل</th>
                    <th>السائق</th>
                    <th class="center">الرقم الوظيفي</th>
                    <th>موقف الورش</th>
                    <th class="center">أيام التوقف</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $idx => $row)
                    @php
                        $hasActiveBreakdown = $row['breakdown'] && $row['breakdown']['is_active'];
                        $stoppageDays = $hasActiveBreakdown ? $row['breakdown']['days_in_workshop'] : null;
                    @endphp
                    <tr>
                        <td class="center">{{ $idx + 1 }}</td>
                        <td class="center">{{ $row['equipment_code'] }}</td>
                        <td>{{ $row['equipment_type'] }}</td>
                        <td class="center {{ $row['is_workshop'] ? 'danger' : ($row['is_working'] ? 'ok' : '') }}">
                            {{ $row['equipment_status'] }}
                        </td>
                        <td>{{ $row['driver']['name'] ?? 'بدون سائق' }}</td>
                        <td class="center">{{ ($row['driver'] && $row['driver']['employee_id'] !== '') ? $row['driver']['employee_id'] : '—' }}</td>
                        <td class="{{ $row['is_workshop'] ? 'danger' : 'ok' }}">
                            @if ($hasActiveBreakdown)
                                {{ $row['breakdown']['workshop_name'] ?: 'الورشة' }}
                                {{ $row['breakdown']['workshop_status'] ? '('.$row['breakdown']['workshop_status'].')' : '' }}
                                {{ $row['breakdown']['fault_description'] ? '— '.$row['breakdown']['fault_description'] : '' }}
                            @elseif ($row['is_workshop'])
                                متعطلة بالورشة
                            @else
                                سليمة
                            @endif
                        </td>
                        <td class="center {{ $stoppageDays !== null ? 'danger' : '' }}">
                            {{ $stoppageDays !== null ? $stoppageDays.' يوم' : '—' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach
</body>
</html>

