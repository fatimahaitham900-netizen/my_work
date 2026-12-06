<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DailyMaintenanceDeviation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DailyMaintenanceDeviationService
{
    public function __construct(
        private readonly CsvExportService $csvExportService,
        private readonly ModuleSpreadsheetImportService $spreadsheetImportService,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<DailyMaintenanceDeviation>
     */
    public function filteredQuery(array $filters): Builder
    {
        $query = DailyMaintenanceDeviation::query();

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $sub) use ($search): void {
                $sub->where('branch', 'like', "%{$search}%")
                    ->orWhere('site_location', 'like', "%{$search}%")
                    ->orWhere('equipment_type', 'like', "%{$search}%")
                    ->orWhere('equipment_code', 'like', "%{$search}%")
                    ->orWhere('maintenance_response', 'like', "%{$search}%");
            });
        }

        foreach (['branch', 'site_location', 'equipment_type'] as $column) {
            $val = trim((string) ($filters[$column] ?? ''));
            if ($val !== '') {
                $query->where($column, $val);
            }
        }

        $reportDate = trim((string) ($filters['report_date'] ?? ''));
        if ($reportDate !== '') {
            $query->whereDate('report_date', $reportDate);
        }

        return $query
            ->orderByDesc('report_date')
            ->orderBy('id');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, DailyMaintenanceDeviation>
     */
    public function paginate(array $filters, int $perPage = 100): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)->paginate($perPage)->withQueryString();
    }

    /**
     * @return array{total: int, days_count: int, branches_count: int, unique_equipment: int}
     */
    public function kpis(): array
    {
        return [
            'total' => DailyMaintenanceDeviation::query()->count(),
            'days_count' => DailyMaintenanceDeviation::query()
                ->whereNotNull('report_date')
                ->distinct('report_date')
                ->count('report_date'),
            'branches_count' => DailyMaintenanceDeviation::query()
                ->whereNotNull('branch')
                ->where('branch', '!=', '')
                ->distinct('branch')
                ->count('branch'),
            'unique_equipment' => DailyMaintenanceDeviation::query()
                ->whereNotNull('equipment_code')
                ->where('equipment_code', '!=', '')
                ->distinct('equipment_code')
                ->count('equipment_code'),
        ];
    }

    /**
     * @return array{branches: list<string>, site_locations: list<string>, equipment_types: list<string>, report_dates: list<string>}
     */
    public function filterOptions(): array
    {
        $distinct = static fn (string $column): array => DailyMaintenanceDeviation::query()
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->orderBy($column)
            ->pluck($column)
            ->all();

        $dates = DailyMaintenanceDeviation::query()
            ->whereNotNull('report_date')
            ->select('report_date')
            ->distinct()
            ->orderByDesc('report_date')
            ->pluck('report_date')
            ->map(static fn (mixed $d): string => $d instanceof Carbon ? $d->toDateString() : Carbon::parse((string) $d)->toDateString())
            ->values()
            ->all();

        return [
            'branches' => $distinct('branch'),
            'site_locations' => $distinct('site_location'),
            'equipment_types' => $distinct('equipment_type'),
            'report_dates' => $dates,
        ];
    }

    /**
     * Build monthly cumulative matrix (days 1..daysInMonth) showing each equipment
     * and which days of the month it appeared in the daily maintenance deviation report.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     month_label: string,
     *     days: list<int>,
     *     rows: list<array{equipment_code: string, equipment_type: string, branch: string, site_location: string, day_marks: array<int, int>, total_count: int}>,
     *     day_totals: array<int, int>,
     *     grand_total: int
     * }
     */
    public function monthlyCumulativeMatrix(array $filters = []): array
    {
        // Permanent cumulative history: includes soft-deleted rows so purging daily data NEVER erases cumulative history.
        $query = DailyMaintenanceDeviation::withTrashed();

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $sub) use ($search): void {
                $sub->where('branch', 'like', "%{$search}%")
                    ->orWhere('site_location', 'like', "%{$search}%")
                    ->orWhere('equipment_type', 'like', "%{$search}%")
                    ->orWhere('equipment_code', 'like', "%{$search}%")
                    ->orWhere('maintenance_response', 'like', "%{$search}%");
            });
        }

        foreach (['branch', 'site_location', 'equipment_type'] as $column) {
            $val = trim((string) ($filters[$column] ?? ''));
            if ($val !== '') {
                $query->where($column, $val);
            }
        }

        $records = $query
            ->orderBy('report_date')
            ->orderBy('id')
            ->get([
                'equipment_code',
                'equipment_type',
                'branch',
                'site_location',
                'report_date',
            ]);

        $latestDate = $records->pluck('report_date')->filter()->sortDesc()->first();
        $refCarbon = $latestDate instanceof Carbon ? $latestDate : now();
        $daysInMonth = $refCarbon->daysInMonth;
        $days = range(1, $daysInMonth);

        $grouped = [];
        $dayTotals = array_fill_keys($days, 0);

        foreach ($records as $rec) {
            $code = strtoupper(trim((string) ($rec->equipment_code ?? '')));
            if ($code === '') {
                continue;
            }

            if (! isset($grouped[$code])) {
                $grouped[$code] = [
                    'equipment_code' => trim((string) $rec->equipment_code),
                    'equipment_type' => trim((string) ($rec->equipment_type ?? '')) ?: '—',
                    'branch' => trim((string) ($rec->branch ?? '')) ?: '—',
                    'site_location' => trim((string) ($rec->site_location ?? '')) ?: '—',
                    'day_marks' => [],
                    'total_count' => 0,
                ];
            }

            if ($rec->report_date instanceof Carbon) {
                $dayNum = (int) $rec->report_date->day;
                if ($dayNum >= 1 && $dayNum <= $daysInMonth && ! isset($grouped[$code]['day_marks'][$dayNum])) {
                    $grouped[$code]['day_marks'][$dayNum] = 1;
                    $grouped[$code]['total_count']++;
                    $dayTotals[$dayNum] = ($dayTotals[$dayNum] ?? 0) + 1;
                }
            }
        }

        $rows = array_values($grouped);
        usort($rows, static fn (array $a, array $b): int => $b['total_count'] <=> $a['total_count']
            ?: strcmp($a['equipment_code'], $b['equipment_code']));

        return [
            'month_label' => $refCarbon->format('m/Y'),
            'days' => $days,
            'rows' => $rows,
            'day_totals' => $dayTotals,
            'grand_total' => array_sum(array_column($rows, 'total_count')),
        ];
    }

    /**
     * Cumulative spreadsheet import: replaces ONLY records matching the imported date(s),
     * preserving all other dates permanently.
     *
     * @return array{imported: int, replaced: int, report_date: string}
     */
    public function importCumulative(UploadedFile $file, ?string $selectedDate = null): array
    {
        $headerAliases = [
            'branch' => ['الفرع', 'فرع', 'branch'],
            'site_location' => ['الموقع', 'المشروع', 'الموقع / المشروع', 'الورشة', 'site_location', 'location'],
            'equipment_type' => ['النوع', 'نوع المعدة', 'نوع المعده', 'المعدة', 'equipment_type', 'type'],
            'equipment_code' => ['الكود', 'كود المعدة', 'كود المعده', 'كود', 'equipment_code', 'code'],
            'working_hours' => ['ساعات العمل', 'ساعات التشغيل', 'الساعات', 'working_hours', 'hours'],
            'report_date' => ['التاريخ', 'تاريخ', 'تاريخ التقرير', 'report_date', 'date'],
            'maintenance_response' => ['رد الصيانة', 'رد الصيانه', 'ملاحظات', 'الرد', 'maintenance_response', 'notes'],
        ];

        $rawRows = $this->spreadsheetImportService->extractSpreadsheetRows($file, $headerAliases);
        $explicitDate = $selectedDate ? self::parseDateValue($selectedDate) : null;
        $fallbackDate = $explicitDate ?? now()->subDay()->toDateString();

        $headerRowIndex = null;
        /** @var array<int, string> $columnMap */
        $columnMap = [];

        foreach ($rawRows as $rowIdx => $row) {
            if (! is_array($row)) {
                continue;
            }
            $matched = [];
            foreach ($row as $colIdx => $cell) {
                $clean = self::normalizeHeader((string) ($cell ?? ''));
                if ($clean === '') {
                    continue;
                }
                foreach ($headerAliases as $field => $aliases) {
                    foreach ($aliases as $alias) {
                        if ($clean === self::normalizeHeader($alias)) {
                            $matched[(int) $colIdx] = $field;
                            break 2;
                        }
                    }
                }
            }

            if (count($matched) >= 3) {
                $headerRowIndex = (int) $rowIdx;
                $columnMap = $matched;
                break;
            }
        }

        if ($headerRowIndex === null || $columnMap === []) {
            return ['imported' => 0, 'replaced' => 0, 'report_date' => $fallbackDate];
        }

        /** @var list<array<string, ?string>> $rowsToInsert */
        $rowsToInsert = [];
        /** @var array<string, bool> $datesToReplace */
        $datesToReplace = [];

        foreach (array_slice($rawRows, $headerRowIndex + 1) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $data = [
                'branch' => null,
                'site_location' => null,
                'equipment_type' => null,
                'equipment_code' => null,
                'working_hours' => null,
                'report_date' => null,
                'maintenance_response' => null,
            ];

            foreach ($columnMap as $colIdx => $field) {
                $val = $row[$colIdx] ?? null;
                if ($field === 'report_date') {
                    $data['report_date'] = self::parseDateValue($val);
                } else {
                    $text = trim((string) ($val ?? ''));
                    $data[$field] = $text !== '' ? $text : null;
                }
            }

            $hasContent = ($data['equipment_code'] !== null)
                || ($data['branch'] !== null)
                || ($data['site_location'] !== null)
                || ($data['maintenance_response'] !== null);

            if (! $hasContent) {
                continue;
            }

            if (in_array($data['branch'], ['الفرع', 'الإجمالي', 'الاجمالي'], true)) {
                continue;
            }

            // If user explicitly picked a date in the import modal, honor it; otherwise use parsed row date or fallback.
            $resolvedDate = $explicitDate ?? $data['report_date'] ?? $fallbackDate;
            $data['report_date'] = $resolvedDate;
            $datesToReplace[$resolvedDate] = true;

            $rowsToInsert[] = $data;
        }

        if ($rowsToInsert === []) {
            return ['imported' => 0, 'replaced' => 0, 'report_date' => $fallbackDate];
        }

        // Clear ONLY records belonging to the exact date(s) being imported (keep all other days untouched!)
        $replaced = 0;
        foreach (array_keys($datesToReplace) as $dateStr) {
            $replaced += DailyMaintenanceDeviation::withTrashed()
                ->whereDate('report_date', $dateStr)
                ->forceDelete();
        }

        foreach ($rowsToInsert as $rowPayload) {
            DailyMaintenanceDeviation::query()->create($rowPayload);
        }

        $primaryDate = array_key_first($datesToReplace) ?? $fallbackDate;

        return [
            'imported' => count($rowsToInsert),
            'replaced' => $replaced,
            'report_date' => $primaryDate,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): DailyMaintenanceDeviation
    {
        if (! empty($data['report_date'])) {
            $data['report_date'] = self::parseDateValue($data['report_date']);
        }

        return DailyMaintenanceDeviation::query()->create($data);
    }

    public function delete(DailyMaintenanceDeviation $record): void
    {
        $record->delete();
    }

    public function purgeAll(): int
    {
        $count = DailyMaintenanceDeviation::query()->count();
        DailyMaintenanceDeviation::query()->delete();

        return $count;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportExcel(array $filters): StreamedResponse
    {
        $records = $this->filteredQuery($filters)->get();

        $headers = [
            'م',
            'الفرع',
            'الموقع',
            'النوع',
            'الكود',
            'ساعات العمل',
            'التاريخ',
            'رد الصيانة',
        ];

        $rows = $records->values()->map(static fn (DailyMaintenanceDeviation $item, int $index): array => [
            $index + 1,
            $item->branch ?? '',
            $item->site_location ?? '',
            $item->equipment_type ?? '',
            $item->equipment_code ?? '',
            $item->working_hours ?? '',
            $item->report_date?->format('d/m/Y') ?? '',
            $item->maintenance_response ?? '',
        ]);

        return $this->csvExportService->stream(
            filename: 'daily-maintenance-deviations-'.now()->format('Y-m-d').'.xlsx',
            auditableClass: DailyMaintenanceDeviation::class,
            headers: $headers,
            rows: $rows,
            filters: $filters,
            sheetTitle: 'انحراف الصيانة اليومية',
        );
    }

    /**
     * Export the monthly cumulative matrix (days 1..daysInMonth + totals) as a styled RTL Excel (.xlsx) workbook.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportCumulativeExcel(array $filters): StreamedResponse
    {
        $matrix = $this->monthlyCumulativeMatrix($filters);
        $days = $matrix['days'];

        $headers = ['م', 'الكود', 'النوع', 'الفرع', 'الموقع'];
        foreach ($days as $dayNum) {
            $headers[] = (string) $dayNum;
        }
        $headers[] = 'إجمالي التكرار';

        $rows = [];
        foreach ($matrix['rows'] as $idx => $cRow) {
            $excelRow = [
                $idx + 1,
                $cRow['equipment_code'],
                $cRow['equipment_type'],
                $cRow['branch'],
                $cRow['site_location'],
            ];
            foreach ($days as $dayNum) {
                $excelRow[] = isset($cRow['day_marks'][$dayNum]) ? 1 : '—';
            }
            $excelRow[] = (int) $cRow['total_count'];
            $rows[] = $excelRow;
        }

        if ($rows !== []) {
            $footer = ['', 'الإجمالي اليومي', '', '', ''];
            foreach ($days as $dayNum) {
                $dt = (int) ($matrix['day_totals'][$dayNum] ?? 0);
                $footer[] = $dt > 0 ? $dt : '—';
            }
            $footer[] = (int) $matrix['grand_total'];
            $rows[] = $footer;
        }

        return $this->csvExportService->stream(
            filename: 'daily-maintenance-cumulative-'.now()->format('Y-m-d').'.xlsx',
            auditableClass: DailyMaintenanceDeviation::class,
            headers: $headers,
            rows: $rows,
            filters: array_merge($filters, ['mode' => 'cumulative']),
            sheetTitle: 'تراكمي انحراف الصيانة اليومية — شهر '.$matrix['month_label'],
        );
    }

    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'م',
            'الفرع',
            'الموقع',
            'النوع',
            'الكود',
            'ساعات العمل',
            'التاريخ',
            'رد الصيانة',
        ];

        $sampleRows = [
            [1, 'المدينة المنورة', 'AL Madinah housing/ارض النقل', 'مولدات كهرباء', 'GN_000057', '8', '05/12/2026', 'يوم بعد يوم'],
        ];

        return $this->csvExportService->stream(
            filename: 'daily-maintenance-deviations-template.xlsx',
            auditableClass: DailyMaintenanceDeviation::class,
            headers: $headers,
            rows: $sampleRows,
            filters: ['template' => true],
            sheetTitle: 'نموذج انحراف الصيانة اليومية',
        );
    }

    public static function parseDateValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            $num = (float) $value;
            if ($num > 20000 && $num < 70000) {
                $dt = Carbon::create(1899, 12, 30)?->addDays((int) round($num));
                if ($dt instanceof Carbon) {
                    return $dt->toDateString();
                }
            }
        }

        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }

        // Convert Arabic-Indic digits and backslashes (e.g. 5\12\2026)
        $str = str_replace(['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'], ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], $str);
        $str = str_replace('\\', '/', $str);

        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $str, $m) === 1) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }
        }

        if (preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/', $str, $m) === 1) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
            $d = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }
        }

        try {
            return Carbon::parse($str)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private static function normalizeHeader(string $header): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;
        $clean = trim(preg_replace('/\s+/u', ' ', $header) ?? '');

        return mb_strtolower($clean, 'UTF-8');
    }

    private static function duplicateSignature(string $code, string $date, string $response): string
    {
        return strtoupper(trim($code)).'|'.trim($date).'|'.mb_strtolower(trim($response), 'UTF-8');
    }
}
