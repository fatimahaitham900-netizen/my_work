<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PreventiveMaintenanceDeviation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PreventiveMaintenanceDeviationService
{
    public function __construct(
        private readonly CsvExportService $csvExportService,
        private readonly ModuleSpreadsheetImportService $spreadsheetImportService,
    ) {}

    /**
     * Single-query map of normalized equipment_code => total times it appeared across all reports.
     *
     * @return array<string, int>
     */
    public function repeatCountsByCode(): array
    {
        $counts = [];
        $rows = PreventiveMaintenanceDeviation::withTrashed()
            ->whereNotNull('equipment_code')
            ->where('equipment_code', '!=', '')
            ->get(['equipment_code', 'report_date']);

        $seenPerCodeDay = [];
        foreach ($rows as $row) {
            $norm = strtoupper(trim((string) $row->equipment_code));
            if ($norm === '') {
                continue;
            }
            $dayKey = $row->report_date?->toDateString() ?? ('id_'.spl_object_id($row));
            if (! isset($seenPerCodeDay[$norm][$dayKey])) {
                $seenPerCodeDay[$norm][$dayKey] = true;
                $counts[$norm] = ($counts[$norm] ?? 0) + 1;
            }
        }

        return $counts;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<PreventiveMaintenanceDeviation>
     */
    public function filteredQuery(array $filters): Builder
    {
        $query = PreventiveMaintenanceDeviation::query();

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $sub) use ($search): void {
                $sub->where('branch', 'like', "%{$search}%")
                    ->orWhere('equipment_type', 'like', "%{$search}%")
                    ->orWhere('equipment_code', 'like', "%{$search}%")
                    ->orWhere('meter_reading', 'like', "%{$search}%")
                    ->orWhere('items_text', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        foreach (['branch', 'equipment_type'] as $column) {
            $val = trim((string) ($filters[$column] ?? ''));
            if ($val !== '') {
                $query->where($column, $val);
            }
        }

        $reportDate = trim((string) ($filters['report_date'] ?? ''));
        if ($reportDate !== '') {
            $query->whereDate('report_date', $reportDate);
        }

        if ((string) ($filters['repeated_only'] ?? '') === '1') {
            $repeatedCodes = array_keys(array_filter(
                $this->repeatCountsByCode(),
                static fn (int $cnt): bool => $cnt >= 2,
            ));

            if ($repeatedCodes === []) {
                $query->whereRaw('1 = 0');
            } else {
                $placeholders = implode(', ', array_fill(0, count($repeatedCodes), '?'));
                $query->whereRaw("UPPER(TRIM(equipment_code)) IN ({$placeholders})", $repeatedCodes);
            }
        }

        return $query
            ->orderByDesc('report_date')
            ->orderBy('id');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, PreventiveMaintenanceDeviation>
     */
    public function paginate(array $filters, int $perPage = 100): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)->paginate($perPage)->withQueryString();
    }

    /**
     * @return array{total: int, repeated_equipment: int, days_count: int, unique_equipment: int}
     */
    public function kpis(): array
    {
        $counts = $this->repeatCountsByCode();
        $repeated = count(array_filter($counts, static fn (int $c): bool => $c >= 2));

        return [
            'total' => PreventiveMaintenanceDeviation::query()->count(),
            'repeated_equipment' => $repeated,
            'days_count' => PreventiveMaintenanceDeviation::query()
                ->whereNotNull('report_date')
                ->distinct('report_date')
                ->count('report_date'),
            'unique_equipment' => count($counts),
        ];
    }

    /**
     * @return array{branches: list<string>, equipment_types: list<string>, report_dates: list<string>}
     */
    public function filterOptions(): array
    {
        $distinct = static fn (string $column): array => PreventiveMaintenanceDeviation::query()
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->orderBy($column)
            ->pluck($column)
            ->all();

        $dates = PreventiveMaintenanceDeviation::query()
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
            'equipment_types' => $distinct('equipment_type'),
            'report_dates' => $dates,
        ];
    }

    /**
     * Build monthly cumulative matrix (days 1..daysInMonth) showing each equipment
     * and which days of the month it repeated in the preventive maintenance deviation report.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     month_label: string,
     *     days: list<int>,
     *     rows: list<array{equipment_code: string, equipment_type: string, branch: string, day_marks: array<int, int>, total_count: int}>,
     *     day_totals: array<int, int>,
     *     grand_total: int
     * }
     */
    public function monthlyCumulativeMatrix(array $filters = []): array
    {
        // Permanent cumulative history: includes soft-deleted rows so purging daily data NEVER erases cumulative history.
        $query = PreventiveMaintenanceDeviation::withTrashed();

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $sub) use ($search): void {
                $sub->where('branch', 'like', "%{$search}%")
                    ->orWhere('equipment_type', 'like', "%{$search}%")
                    ->orWhere('equipment_code', 'like', "%{$search}%")
                    ->orWhere('meter_reading', 'like', "%{$search}%")
                    ->orWhere('items_text', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        foreach (['branch', 'equipment_type'] as $column) {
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
        if ((string) ($filters['repeated_only'] ?? '') === '1') {
            $rows = array_values(array_filter($rows, static fn (array $r): bool => $r['total_count'] >= 2));
        }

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
     * Cumulative daily import matching the preventive maintenance plan template:
     * م | الفرع | نوع المعدة | الكود | العداد | الأصناف (اسم الصنف) | الملاحظات | [التاريخ]
     *
     * Handles multi-line merged rows, extracts report date from title row if present,
     * and NEVER deletes previous days' records.
     *
     * @return array{imported: int, skipped: int, report_date: string}
     */
    public function importCumulative(UploadedFile $file, ?string $fallbackDate = null): array
    {
        $detectedTitleDate = null;

        $headerAliases = [
            'branch' => ['الفرع', 'فرع', 'branch'],
            'equipment_type' => ['نوع المعدة', 'نوع المعده', 'النوع', 'المعدة', 'equipment_type', 'type'],
            'equipment_code' => ['الكود', 'كود المعدة', 'كود المعده', 'كود', 'equipment_code', 'code'],
            'meter_reading' => ['العداد', 'قراءة العداد', 'ساعات العمل', 'meter_reading', 'meter'],
            'items_text' => ['الاصناف', 'الأصناف', 'اسم الصنف', 'الصنف', 'الاصناف / اسم الصنف', 'items', 'items_text'],
            'notes' => ['الملاحظات', 'ملاحظات', 'ملاحظة', 'ملاحظه', 'notes'],
            'report_date' => ['التاريخ', 'تاريخ', 'تاريخ التقرير', 'report_date', 'date'],
        ];

        $rawRows = $this->spreadsheetImportService->extractSpreadsheetRows($file, $headerAliases);

        $headerRowIndex = null;
        /** @var array<int, string> $columnMap */
        $columnMap = [];

        foreach ($rawRows as $rowIdx => $row) {
            if (! is_array($row)) {
                continue;
            }

            // Look for an embedded date in title rows above the header (e.g. "في تاريخ 21/11/2026")
            if ($detectedTitleDate === null) {
                $joined = implode(' ', array_map(static fn (mixed $v): string => trim((string) ($v ?? '')), $row));
                if (preg_match('/(\d{1,2}[\/\\\\\-]\d{1,2}[\/\\\\\-]\d{4}|\d{4}[\/\\\\\-]\d{1,2}[\/\\\\\-]\d{1,2})/', $joined, $dm) === 1) {
                    $detectedTitleDate = DailyMaintenanceDeviationService::parseDateValue($dm[1]);
                }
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

        $explicitDate = $fallbackDate ? DailyMaintenanceDeviationService::parseDateValue($fallbackDate) : null;
        $defaultDate = $explicitDate ?? $detectedTitleDate ?? now()->subDay()->toDateString();

        if ($headerRowIndex === null || $columnMap === []) {
            return ['imported' => 0, 'replaced' => 0, 'report_date' => $defaultDate];
        }

        // First pass: merge continuation rows (when Excel splits items across merged cells)
        /** @var list<array<string, ?string>> $normalizedRows */
        $normalizedRows = [];
        /** @var array<string, bool> $datesToReplace */
        $datesToReplace = [];

        foreach (array_slice($rawRows, $headerRowIndex + 1) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $entry = [
                'branch' => null,
                'equipment_type' => null,
                'equipment_code' => null,
                'meter_reading' => null,
                'items_text' => null,
                'notes' => null,
                'report_date' => null,
            ];

            foreach ($columnMap as $colIdx => $field) {
                $val = $row[$colIdx] ?? null;
                if ($field === 'report_date') {
                    $entry['report_date'] = DailyMaintenanceDeviationService::parseDateValue($val);
                } else {
                    $text = trim((string) ($val ?? ''));
                    $entry[$field] = $text !== '' ? $text : null;
                }
            }

            // Skip secondary sub-header row (e.g. "اسم الصنف")
            if ($entry['equipment_code'] === null && $entry['branch'] === null && in_array($entry['items_text'], ['اسم الصنف', 'الأصناف', 'الاصناف'], true)) {
                continue;
            }

            // Skip completely empty rows
            if (
                $entry['equipment_code'] === null
                && $entry['branch'] === null
                && $entry['items_text'] === null
                && $entry['notes'] === null
            ) {
                continue;
            }

            // If this is a continuation row (no equipment_code & no branch, only extra item line), merge into previous row
            if ($entry['equipment_code'] === null && $entry['branch'] === null && $entry['items_text'] !== null && $normalizedRows !== []) {
                $lastIdx = count($normalizedRows) - 1;
                $prevItems = $normalizedRows[$lastIdx]['items_text'] ?? '';
                $normalizedRows[$lastIdx]['items_text'] = $prevItems !== ''
                    ? $prevItems."\n".$entry['items_text']
                    : $entry['items_text'];

                continue;
            }

            $resolvedDate = $explicitDate ?? $entry['report_date'] ?? $defaultDate;
            $entry['report_date'] = $resolvedDate;
            $datesToReplace[$resolvedDate] = true;

            $normalizedRows[] = $entry;
        }

        if ($normalizedRows === []) {
            return ['imported' => 0, 'replaced' => 0, 'report_date' => $defaultDate];
        }

        // Clear ONLY records belonging to the exact date(s) being imported (keep all other days untouched!)
        $replaced = 0;
        foreach (array_keys($datesToReplace) as $dateStr) {
            $replaced += PreventiveMaintenanceDeviation::withTrashed()
                ->whereDate('report_date', $dateStr)
                ->forceDelete();
        }

        foreach ($normalizedRows as $entry) {
            PreventiveMaintenanceDeviation::query()->create($entry);
        }

        $primaryDate = array_key_first($datesToReplace) ?? $defaultDate;

        return [
            'imported' => count($normalizedRows),
            'replaced' => $replaced,
            'report_date' => $primaryDate,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): PreventiveMaintenanceDeviation
    {
        if (! empty($data['report_date'])) {
            $data['report_date'] = DailyMaintenanceDeviationService::parseDateValue($data['report_date']);
        } else {
            $data['report_date'] = now()->subDay()->toDateString();
        }

        return PreventiveMaintenanceDeviation::query()->create($data);
    }

    public function delete(PreventiveMaintenanceDeviation $record): void
    {
        $record->delete();
    }

    public function purgeAll(): int
    {
        $count = PreventiveMaintenanceDeviation::query()->count();
        PreventiveMaintenanceDeviation::query()->delete();

        return $count;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportExcel(array $filters): StreamedResponse
    {
        $records = $this->filteredQuery($filters)->get();
        $repeatCounts = $this->repeatCountsByCode();

        $headers = [
            'م',
            'الفرع',
            'نوع المعدة',
            'الكود',
            'التكرار',
            'العداد',
            'الأصناف',
            'الملاحظات',
            'تاريخ التقرير',
        ];

        $rows = $records->values()->map(static function (PreventiveMaintenanceDeviation $item, int $index) use ($repeatCounts): array {
            $norm = strtoupper(trim((string) ($item->equipment_code ?? '')));

            return [
                $index + 1,
                $item->branch ?? '',
                $item->equipment_type ?? '',
                $item->equipment_code ?? '',
                $norm !== '' ? ($repeatCounts[$norm] ?? 1) : 1,
                $item->meter_reading ?? '',
                $item->items_text ?? '',
                $item->notes ?? '',
                $item->report_date?->format('d/m/Y') ?? '',
            ];
        });

        return $this->csvExportService->stream(
            filename: 'preventive-maintenance-deviations-'.now()->format('Y-m-d').'.xlsx',
            auditableClass: PreventiveMaintenanceDeviation::class,
            headers: $headers,
            rows: $rows,
            filters: $filters,
            sheetTitle: 'انحراف الصيانة الوقائية',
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

        $headers = ['م', 'الكود', 'نوع المعدة', 'الفرع'];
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
            ];
            foreach ($days as $dayNum) {
                $excelRow[] = isset($cRow['day_marks'][$dayNum]) ? 1 : '—';
            }
            $excelRow[] = (int) $cRow['total_count'];
            $rows[] = $excelRow;
        }

        if ($rows !== []) {
            $footer = ['', 'الإجمالي اليومي', '', ''];
            foreach ($days as $dayNum) {
                $dt = (int) ($matrix['day_totals'][$dayNum] ?? 0);
                $footer[] = $dt > 0 ? $dt : '—';
            }
            $footer[] = (int) $matrix['grand_total'];
            $rows[] = $footer;
        }

        return $this->csvExportService->stream(
            filename: 'preventive-maintenance-cumulative-'.now()->format('Y-m-d').'.xlsx',
            auditableClass: PreventiveMaintenanceDeviation::class,
            headers: $headers,
            rows: $rows,
            filters: array_merge($filters, ['mode' => 'cumulative']),
            sheetTitle: 'تراكمي انحراف الصيانة الوقائية — شهر '.$matrix['month_label'],
        );
    }

    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'م',
            'الفرع',
            'نوع المعدة',
            'الكود',
            'العداد',
            'الأصناف',
            'الملاحظات',
            'التاريخ',
        ];

        $sampleRows = [
            [1, 'فرع احد رفيدة', 'جريدرات', 'GR_000003', '5495', 'SWING MOTOR GEAR OIL TRANS DRIVE 50', 'تأخر توريد موازنة زيت الماكينة، عدم توفر دعم مالي ولوجيستي، وعدم توريد موازنة الفلاتر', '21/11/2026'],
        ];

        return $this->csvExportService->stream(
            filename: 'preventive-maintenance-deviations-template.xlsx',
            auditableClass: PreventiveMaintenanceDeviation::class,
            headers: $headers,
            rows: $sampleRows,
            filters: ['template' => true],
            sheetTitle: 'نموذج انحراف الصيانة الوقائية',
        );
    }

    private static function normalizeHeader(string $header): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;
        $clean = trim(preg_replace('/\s+/u', ' ', $header) ?? '');

        return mb_strtolower($clean, 'UTF-8');
    }

    private static function duplicateSignature(string $code, string $date): string
    {
        return strtoupper(trim($code)).'|'.trim($date);
    }
}
