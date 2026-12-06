<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Driver;
use App\Models\EquipmentDistribution;
use App\Models\IdleProjectEquipment;
use App\Models\IdleProjectEquipmentDailyLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IdleProjectEquipmentService
{
    public function __construct(
        private readonly CsvExportService $csvExportService,
        private readonly AuditLogPresenter $auditLogPresenter,
    ) {}

    public static function normalizeCode(?string $code): string
    {
        if ($code === null) {
            return '';
        }

        return strtoupper(preg_replace('/[\s\-_]+/u', '', trim($code)) ?? '');
    }

    public static function isIdleProjectDistribution(?string $status, ?string $notes = null): bool
    {
        $cleanStatus = trim(preg_replace('/\s+/u', ' ', (string) $status) ?? '');
        $cleanNotes = trim(preg_replace('/\s+/u', ' ', (string) $notes) ?? '');

        if (
            str_contains($cleanStatus, 'بدون سائق')
            || str_contains($cleanStatus, 'بلا سائق')
            || str_contains($cleanStatus, 'متعطل')
        ) {
            return false;
        }

        if (str_contains($cleanStatus, 'بدون عمل') || str_contains($cleanStatus, 'بلا عمل')) {
            return true;
        }

        return str_contains($cleanNotes, 'بدون عمل') || str_contains($cleanNotes, 'بلا عمل');
    }

    public static function resolveIdleStatusLabel(?string $status, ?string $notes = null): string
    {
        $cleanStatus = trim(preg_replace('/\s+/u', ' ', (string) $status) ?? '');
        $cleanNotes = trim(preg_replace('/\s+/u', ' ', (string) $notes) ?? '');

        if (str_contains($cleanNotes, 'بدون عمل فعلي')) {
            return 'بدون عمل فعلي';
        }

        if (str_contains($cleanStatus, 'بدون عمل') || str_contains($cleanStatus, 'بلا عمل')) {
            return $cleanStatus;
        }

        if (str_contains($cleanNotes, 'بدون عمل') || str_contains($cleanNotes, 'بلا عمل')) {
            return 'بدون عمل فعلي';
        }

        return $cleanStatus !== '' ? $cleanStatus : 'بدون عمل فعلي';
    }

    public static function defaultReportDate(): string
    {
        return now()->subDay()->toDateString();
    }

    /**
     * Sync daily snapshot of idle equipment (بدون عمل / بدون عمل فعلي)
     * from EquipmentDistribution + Driver, defaulting to yesterday's report date.
     *
     * Preserves all previously saved daily snapshots even if equipment_distributions is purged/empty.
     *
     * @return array{date: string, synced: int, preserved: bool}
     */
    public function syncDailyFromSources(?string $date = null): array
    {
        $targetDate = $date ? Carbon::parse($date)->toDateString() : self::defaultReportDate();

        // Critical safeguard: if توزيعة المعدات is purged/empty, preserve all saved daily history untouched.
        if (! EquipmentDistribution::query()->exists()) {
            return [
                'date' => $targetDate,
                'synced' => 0,
                'preserved' => true,
            ];
        }

        $driversByCode = [];
        $drivers = Driver::query()
            ->where('staff_category', Driver::CATEGORY_DRIVER)
            ->whereNotNull('equipment_code')
            ->where('equipment_code', '!=', '')
            ->get(['equipment_code', 'driver_name', 'employee_id', 'branch', 'site_location']);

        foreach ($drivers as $driver) {
            $driverName = trim((string) ($driver->driver_name ?? ''));
            if ($driverName === '') {
                continue;
            }

            $normCode = self::normalizeCode($driver->equipment_code);
            if ($normCode !== '' && ! isset($driversByCode[$normCode])) {
                $driversByCode[$normCode] = $driver;
            }
        }

        $distributions = EquipmentDistribution::query()
            ->whereNotNull('equipment_code')
            ->where('equipment_code', '!=', '')
            ->orderBy('id')
            ->get(['equipment_code', 'equipment_type', 'branch', 'site_location', 'equipment_status', 'notes']);

        /** @var array<string, array{distribution: EquipmentDistribution, driver: ?Driver}> $matched */
        $matched = [];
        foreach ($distributions as $dist) {
            if (! self::isIdleProjectDistribution($dist->equipment_status, $dist->notes)) {
                continue;
            }

            $normCode = self::normalizeCode($dist->equipment_code);
            if ($normCode === '') {
                continue;
            }

            $matched[$normCode] = [
                'distribution' => $dist,
                'driver' => $driversByCode[$normCode] ?? null,
            ];
        }

        DB::transaction(function () use ($matched, $targetDate): void {
            /** @var array<string, IdleProjectEquipment> $existingByCode */
            $existingByCode = [];
            foreach (IdleProjectEquipment::query()->get() as $existing) {
                $norm = self::normalizeCode($existing->equipment_code);
                if ($norm !== '') {
                    $existingByCode[$norm] = $existing;
                }
            }

            $activeIdsForDate = [];

            foreach ($matched as $normCode => $pair) {
                $dist = $pair['distribution'];
                $driver = $pair['driver'];

                $payload = [
                    'equipment_code' => trim((string) $dist->equipment_code),
                    'equipment_type' => trim((string) ($dist->equipment_type ?? '')) ?: null,
                    'driver_name' => $driver ? (trim((string) ($driver->driver_name ?? '')) ?: null) : null,
                    'employee_id' => $driver ? (trim((string) ($driver->employee_id ?? '')) ?: null) : null,
                    'branch' => trim((string) ($dist->branch ?: ($driver?->branch ?? ''))) ?: null,
                    'site_location' => trim((string) ($dist->site_location ?: ($driver?->site_location ?? ''))) ?: null,
                    'equipment_status' => self::resolveIdleStatusLabel($dist->equipment_status, $dist->notes),
                ];

                if (isset($existingByCode[$normCode])) {
                    $record = $existingByCode[$normCode];
                    $record->fill($payload);
                    if ($record->isDirty()) {
                        $record->save();
                    }
                } else {
                    $record = IdleProjectEquipment::query()->create([
                        ...$payload,
                        'total_idle_days' => 1,
                    ]);
                    $existingByCode[$normCode] = $record;
                }

                $existingLog = IdleProjectEquipmentDailyLog::query()
                    ->where('idle_project_equipment_id', $record->id)
                    ->whereDate('log_date', $targetDate)
                    ->first();

                if ($existingLog) {
                    $existingLog->update([
                        'equipment_status' => $record->equipment_status,
                        'branch' => $record->branch,
                        'site_location' => $record->site_location,
                    ]);
                } else {
                    IdleProjectEquipmentDailyLog::query()->create([
                        'idle_project_equipment_id' => $record->id,
                        'log_date' => $targetDate,
                        'equipment_status' => $record->equipment_status,
                        'branch' => $record->branch,
                        'site_location' => $record->site_location,
                    ]);
                }

                $activeIdsForDate[] = $record->id;
            }

            // Update same-day logs only (never touch past dates)
            $removedSameDayIds = IdleProjectEquipmentDailyLog::query()
                ->whereDate('log_date', $targetDate)
                ->when($activeIdsForDate !== [], static fn (Builder $q): Builder => $q->whereNotIn('idle_project_equipment_id', $activeIdsForDate))
                ->pluck('idle_project_equipment_id')
                ->unique()
                ->all();

            if ($removedSameDayIds !== []) {
                IdleProjectEquipmentDailyLog::query()
                    ->whereDate('log_date', $targetDate)
                    ->whereIn('idle_project_equipment_id', $removedSameDayIds)
                    ->delete();
            }

            // Recalculate total_idle_days from saved daily logs for all affected records
            $affectedIds = array_values(array_unique([...$activeIdsForDate, ...$removedSameDayIds]));
            if ($affectedIds !== []) {
                $countsById = IdleProjectEquipmentDailyLog::query()
                    ->selectRaw('idle_project_equipment_id, COUNT(*) as days_count')
                    ->whereIn('idle_project_equipment_id', $affectedIds)
                    ->groupBy('idle_project_equipment_id')
                    ->pluck('days_count', 'idle_project_equipment_id')
                    ->all();

                foreach ($affectedIds as $id) {
                    $daysCount = (int) ($countsById[$id] ?? 0);
                    if ($daysCount === 0 && in_array($id, $removedSameDayIds, true)) {
                        IdleProjectEquipment::query()->whereKey($id)->delete();
                    } else {
                        IdleProjectEquipment::query()
                            ->whereKey($id)
                            ->update(['total_idle_days' => $daysCount]);
                    }
                }
            }
        });

        DashboardService::clearCache();

        return [
            'date' => $targetDate,
            'synced' => count($matched),
            'preserved' => false,
        ];
    }

    /**
     * Automatically capture yesterday's report snapshot on first visit if sources exist.
     */
    public function syncTodayIfNeeded(): void
    {
        if (! EquipmentDistribution::query()->exists()) {
            return;
        }

        $reportDate = self::defaultReportDate();
        $hasReportLogs = IdleProjectEquipmentDailyLog::query()
            ->whereDate('log_date', $reportDate)
            ->exists();

        if (! $hasReportLogs) {
            $this->syncDailyFromSources($reportDate);
        }
    }

    /**
     * Distinct chronological list of saved daily tracking dates (YYYY-MM-DD).
     *
     * @return list<string>
     */
    public function dailyDates(): array
    {
        return IdleProjectEquipmentDailyLog::query()
            ->whereHas('idleEquipment')
            ->select('log_date')
            ->distinct()
            ->orderBy('log_date')
            ->pluck('log_date')
            ->map(static fn (mixed $d): string => $d instanceof Carbon ? $d->toDateString() : Carbon::parse((string) $d)->toDateString())
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<IdleProjectEquipment>
     */
    public function filteredQuery(array $filters): Builder
    {
        $query = IdleProjectEquipment::query()->with('dailyLogs');

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $subQuery) use ($search): void {
                $subQuery->where('equipment_code', 'like', "%{$search}%")
                    ->orWhere('equipment_type', 'like', "%{$search}%")
                    ->orWhere('driver_name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%")
                    ->orWhere('branch', 'like', "%{$search}%")
                    ->orWhere('site_location', 'like', "%{$search}%")
                    ->orWhere('equipment_status', 'like', "%{$search}%");
            });
        }

        foreach (['branch', 'site_location', 'equipment_type'] as $column) {
            $value = trim((string) ($filters[$column] ?? ''));
            if ($value !== '') {
                $query->where($column, $value);
            }
        }

        $idleBand = (string) ($filters['idle_band'] ?? '');
        if ($idleBand === 'high') {
            $query->where('total_idle_days', '>=', 7);
        } elseif ($idleBand === 'medium') {
            $query->whereBetween('total_idle_days', [4, 6]);
        } elseif ($idleBand === 'low') {
            $query->where('total_idle_days', '<=', 3);
        }

        return $query
            ->orderByRaw("CASE WHEN driver_name IS NOT NULL AND TRIM(driver_name) != '' THEN 0 ELSE 1 END ASC")
            ->orderByDesc('total_idle_days')
            ->orderBy('id');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, IdleProjectEquipment>
     */
    public function paginate(array $filters, int $perPage = 100): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)->paginate($perPage)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function filteredIdleDaysTotal(array $filters): int
    {
        return (int) $this->filteredQuery($filters)->sum('total_idle_days');
    }

    /**
     * @return array{
     *     total: int,
     *     high_idle_days: int,
     *     sum_idle_days: int,
     *     sites_count: int
     * }
     */
    public function kpis(): array
    {
        return [
            'total' => IdleProjectEquipment::query()->count(),
            'high_idle_days' => IdleProjectEquipment::query()->highIdleDays(7)->count(),
            'sum_idle_days' => (int) IdleProjectEquipment::query()->sum('total_idle_days'),
            'sites_count' => IdleProjectEquipment::query()
                ->whereNotNull('site_location')
                ->where('site_location', '!=', '')
                ->distinct('site_location')
                ->count('site_location'),
        ];
    }

    /**
     * @return array{
     *     branches: list<string>,
     *     sites: list<string>,
     *     equipment_types: list<string>
     * }
     */
    public function filterOptions(): array
    {
        $distinct = static fn (string $column): array => IdleProjectEquipment::query()
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->orderBy($column)
            ->pluck($column)
            ->all();

        return [
            'branches' => $distinct('branch'),
            'sites' => $distinct('site_location'),
            'equipment_types' => $distinct('equipment_type'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): IdleProjectEquipment
    {
        return IdleProjectEquipment::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(IdleProjectEquipment $equipment, array $data): IdleProjectEquipment
    {
        $equipment->update($data);

        return $equipment->refresh();
    }

    public function delete(IdleProjectEquipment $equipment): void
    {
        $equipment->delete();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(array $filters): StreamedResponse
    {
        $records = $this->filteredQuery($filters)->get();
        $dailyDates = $this->dailyDates();

        $headers = [
            'م',
            'كود المعدة',
            'نوع المعدة',
            'اسم السائق',
            'الرقم الوظيفي',
            'الفرع',
            'الموقع',
            'حالة المعدة',
        ];

        foreach ($dailyDates as $d) {
            $headers[] = Carbon::parse($d)->format('d/m');
        }
        $headers[] = 'إجمالي أيام التوقف';

        $rows = $records->values()->map(static function (IdleProjectEquipment $item, int $index) use ($dailyDates): array {
            $loggedMap = [];
            foreach ($item->dailyLogs as $log) {
                $loggedMap[$log->log_date->toDateString()] = true;
            }

            $row = [
                $index + 1,
                $item->equipment_code,
                $item->equipment_type,
                $item->driver_name,
                $item->employee_id,
                $item->branch,
                $item->site_location,
                $item->equipment_status,
            ];

            foreach ($dailyDates as $d) {
                $row[] = isset($loggedMap[$d]) ? '1' : '—';
            }

            $row[] = (int) $item->total_idle_days;

            return $row;
        });

        return $this->csvExportService->stream(
            filename: 'idle-project-equipment-'.now()->format('Y-m-d').'.csv',
            auditableClass: IdleProjectEquipment::class,
            headers: $headers,
            rows: $rows,
            filters: $filters,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function detailPayload(IdleProjectEquipment $equipment, bool $canViewAuditLogs): array
    {
        $days = (int) $equipment->total_idle_days;

        return [
            'id' => $equipment->id,
            'title' => sprintf('%s — %s', $equipment->equipment_code ?: 'معدة', $equipment->equipment_type ?: '—'),
            'subtitle' => sprintf('%s • %s', $equipment->branch ?: '—', $equipment->site_location ?: '—'),
            'status_label' => sprintf('%s (%d يوم)', $equipment->equipment_status ?: 'بدون عمل فعلي', $days),
            'status_badge' => $days >= 7
                ? 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20'
                : 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20',
            'fields' => [
                ['label' => 'كود المعدة', 'value' => $equipment->equipment_code ?: '—'],
                ['label' => 'نوع المعدة', 'value' => $equipment->equipment_type ?: '—'],
                ['label' => 'اسم السائق', 'value' => $equipment->driver_name ?: '—'],
                ['label' => 'الرقم الوظيفي', 'value' => $equipment->employee_id ?: '—'],
                ['label' => 'الفرع', 'value' => $equipment->branch ?: '—'],
                ['label' => 'الموقع', 'value' => $equipment->site_location ?: '—'],
                ['label' => 'حالة المعدة', 'value' => $equipment->equipment_status ?: '—'],
                ['label' => 'إجمالي أيام التوقف', 'value' => sprintf('%d يوم', $days)],
            ],
            'record' => [
                'id' => $equipment->id,
                'equipment_code' => $equipment->equipment_code ?? '',
                'equipment_type' => $equipment->equipment_type ?? '',
                'driver_name' => $equipment->driver_name ?? '',
                'employee_id' => $equipment->employee_id ?? '',
                'branch' => $equipment->branch ?? '',
                'site_location' => $equipment->site_location ?? '',
                'equipment_status' => $equipment->equipment_status ?? '',
                'total_idle_days' => (string) $days,
            ],
            'can_view_audit_logs' => $canViewAuditLogs,
            'audit_logs' => $canViewAuditLogs ? $this->auditLogPresenter->forModel($equipment) : [],
        ];
    }
}
