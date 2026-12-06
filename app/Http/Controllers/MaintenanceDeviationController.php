<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesModuleSpreadsheetImport;
use App\Http\Requests\MaintenanceDeviations\FilterMaintenanceDeviationsRequest;
use App\Http\Requests\MaintenanceDeviations\StoreMaintenanceDeviationRequest;
use App\Http\Requests\MaintenanceDeviations\UpdateMaintenanceDeviationRequest;
use App\Models\DailyMaintenanceDeviation;
use App\Models\MaintenanceDeviation;
use App\Models\PreventiveMaintenanceDeviation;
use App\Services\DailyMaintenanceDeviationService;
use App\Services\MaintenanceDeviationService;
use App\Services\PreventiveMaintenanceDeviationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaintenanceDeviationController extends Controller
{
    use HandlesModuleSpreadsheetImport;

    public function __construct(
        private readonly MaintenanceDeviationService $service,
        private readonly DailyMaintenanceDeviationService $dailyService,
        private readonly PreventiveMaintenanceDeviationService $preventiveService,
    ) {}

    protected function importModuleKey(): string
    {
        return 'maintenance-deviations';
    }

    protected function importModelClass(): string
    {
        return MaintenanceDeviation::class;
    }

    public function index(FilterMaintenanceDeviationsRequest $request): View|JsonResponse
    {
        $filters = $request->filters();
        $activeView = match ($filters['view'] ?? 'table') {
            'daily' => 'daily',
            'preventive' => 'preventive',
            default => 'table',
        };
        $records = $this->service->paginate($filters);
        $summary = $this->service->summaryAverages();
        $kpis = $this->service->kpis();
        $dailyRecords = $this->dailyService->paginate($filters);
        $dailyKpis = $this->dailyService->kpis();
        $dailyOptions = $this->dailyService->filterOptions();
        $dailyCumulative = $this->dailyService->monthlyCumulativeMatrix($filters);
        $preventiveRecords = $this->preventiveService->paginate($filters);
        $preventiveKpis = $this->preventiveService->kpis();
        $preventiveOptions = $this->preventiveService->filterOptions();
        $preventiveRepeatCounts = $this->preventiveService->repeatCountsByCode();
        $preventiveCumulative = $this->preventiveService->monthlyCumulativeMatrix($filters);

        if ($request->header('X-Partial') === 'true' || $request->expectsJson()) {
            return response()->json([
                'kpis' => $kpis,
                'table_html' => view('modules.maintenance-deviations._table', [
                    'records' => $records,
                    'summary' => $summary,
                ])->render(),
                'export_url' => route('maintenance-deviations.export', array_filter($filters, static fn (mixed $v): bool => $v !== null && $v !== '')),
                'total' => $records->total(),
            ]);
        }

        return view('modules.maintenance-deviations.index', [
            'records' => $records,
            'summary' => $summary,
            'kpis' => $kpis,
            'activeView' => $activeView,
            'dailyRecords' => $dailyRecords,
            'dailyKpis' => $dailyKpis,
            'dailyOptions' => $dailyOptions,
            'dailyCumulative' => $dailyCumulative,
            'preventiveRecords' => $preventiveRecords,
            'preventiveKpis' => $preventiveKpis,
            'preventiveOptions' => $preventiveOptions,
            'preventiveRepeatCounts' => $preventiveRepeatCounts,
            'preventiveCumulative' => $preventiveCumulative,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, MaintenanceDeviation $maintenanceDeviation): JsonResponse
    {
        Gate::authorize('view', $maintenanceDeviation);

        return response()->json(
            $this->service->detailPayload(
                $maintenanceDeviation,
                (bool) $request->user()?->canViewAuditLogs(),
            ),
        );
    }

    public function store(StoreMaintenanceDeviationRequest $request): JsonResponse|RedirectResponse
    {
        $record = $this->service->create($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'تمت الإضافة بنجاح',
                'data' => $record,
            ], 201);
        }

        return redirect()
            ->route('maintenance-deviations.index')
            ->with('status', 'تمت الإضافة بنجاح');
    }

    public function update(UpdateMaintenanceDeviationRequest $request, MaintenanceDeviation $maintenanceDeviation): JsonResponse|RedirectResponse
    {
        $record = $this->service->update($maintenanceDeviation, $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'تم التحديث بنجاح',
                'data' => $record,
            ]);
        }

        return redirect()
            ->route('maintenance-deviations.index')
            ->with('status', 'تم التحديث بنجاح');
    }

    public function destroy(Request $request, MaintenanceDeviation $maintenanceDeviation): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $maintenanceDeviation);

        $this->service->delete($maintenanceDeviation);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'تم الحذف بنجاح',
            ]);
        }

        return redirect()
            ->route('maintenance-deviations.index')
            ->with('status', 'تم الحذف بنجاح');
    }

    public function export(FilterMaintenanceDeviationsRequest $request): StreamedResponse
    {
        return $this->service->exportCsv($request->filters());
    }

    public function importDaily(Request $request): RedirectResponse
    {
        Gate::authorize('create', MaintenanceDeviation::class);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:20480'],
            'report_date' => ['nullable', 'string', 'max:30'],
        ], [
            'file.required' => 'يرجى اختيار ملف CSV أو Excel للاستيراد التراكمي.',
            'file.mimes' => 'صيغة الملف غير مدعومة. الصيغ المدعومة: CSV, XLSX, XLS.',
        ]);

        try {
            $result = $this->dailyService->importCumulative(
                $validated['file'],
                $validated['report_date'] ?? null,
            );
        } catch (\Throwable $e) {
            return redirect()
                ->route('maintenance-deviations.index', ['view' => 'daily'])
                ->with('error', 'تعذر قراءة الملف المرفوع: '.$e->getMessage());
        }

        if ($result['imported'] === 0) {
            return redirect()
                ->route('maintenance-deviations.index', ['view' => 'daily'])
                ->with('error', 'لم يتم العثور على صفوف صالحة داخل الملف المرفوع. يرجى التحقق من عناوين الأعمدة أو تحميل النموذج.');
        }

        $message = $result['replaced'] > 0
            ? sprintf('تم استيراد وتحديث بيانات يوم (%s) بنجاح: تم إدراج %d سجل وتفريغ %d سجل سابق لنفس اليوم فقط (مع الحفاظ على جميع الأيام الأخرى).', $result['report_date'], $result['imported'], $result['replaced'])
            : sprintf('تم الاستيراد التراكمي ليوم (%s) بنجاح: تم إضافة %d سجل جديد مع الحفاظ الكامل على جميع الأيام السابقة.', $result['report_date'], $result['imported']);

        return redirect()
            ->route('maintenance-deviations.index', ['view' => 'daily'])
            ->with('status', $message);
    }

    public function storeDaily(Request $request): RedirectResponse
    {
        Gate::authorize('create', MaintenanceDeviation::class);

        $validated = $request->validate([
            'branch' => ['nullable', 'string', 'max:150'],
            'site_location' => ['nullable', 'string', 'max:250'],
            'equipment_type' => ['nullable', 'string', 'max:150'],
            'equipment_code' => ['nullable', 'string', 'max:80'],
            'working_hours' => ['nullable', 'string', 'max:30'],
            'report_date' => ['nullable', 'string', 'max:30'],
            'maintenance_response' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->dailyService->create($validated);

        return redirect()
            ->route('maintenance-deviations.index', ['view' => 'daily'])
            ->with('status', 'تم إضافة سجل انحراف الصيانة اليومية بنجاح.');
    }

    public function destroyDaily(DailyMaintenanceDeviation $dailyMaintenanceDeviation): RedirectResponse
    {
        Gate::authorize('delete-deviations');

        $this->dailyService->delete($dailyMaintenanceDeviation);

        return redirect()
            ->route('maintenance-deviations.index', ['view' => 'daily'])
            ->with('status', 'تم حذف السجل بنجاح.');
    }

    public function exportDaily(FilterMaintenanceDeviationsRequest $request): StreamedResponse
    {
        if ($request->query('mode') === 'cumulative') {
            return $this->dailyService->exportCumulativeExcel($request->filters());
        }

        return $this->dailyService->exportExcel($request->filters());
    }

    public function templateDaily(): StreamedResponse
    {
        Gate::authorize('viewAny', MaintenanceDeviation::class);

        return $this->dailyService->downloadTemplate();
    }

    public function purgeDaily(): RedirectResponse
    {
        Gate::authorize('delete-deviations');

        $deleted = $this->dailyService->purgeAll();

        return redirect()
            ->route('maintenance-deviations.index', ['view' => 'daily'])
            ->with('status', $deleted > 0 ? "تم حذف جميع سجلات انحراف الصيانة اليومية ({$deleted} سجل)." : 'الجدول فارغ بالفعل.');
    }

    public function importPreventive(Request $request): RedirectResponse
    {
        Gate::authorize('create', MaintenanceDeviation::class);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:20480'],
            'report_date' => ['nullable', 'string', 'max:30'],
        ], [
            'file.required' => 'يرجى اختيار ملف CSV أو Excel للاستيراد التراكمي.',
            'file.mimes' => 'صيغة الملف غير مدعومة. الصيغ المدعومة: CSV, XLSX, XLS.',
        ]);

        try {
            $result = $this->preventiveService->importCumulative(
                $validated['file'],
                $validated['report_date'] ?? null,
            );
        } catch (\Throwable $e) {
            return redirect()
                ->route('maintenance-deviations.index', ['view' => 'preventive'])
                ->with('error', 'تعذر قراءة الملف المرفوع: '.$e->getMessage());
        }

        if ($result['imported'] === 0) {
            return redirect()
                ->route('maintenance-deviations.index', ['view' => 'preventive'])
                ->with('error', 'لم يتم العثور على صفوف صالحة داخل الملف المرفوع. يرجى التحقق من عناوين الأعمدة أو تحميل النموذج.');
        }

        $message = $result['replaced'] > 0
            ? sprintf('تم استيراد وتحديث بيانات يوم (%s) بنجاح: تم إدراج %d سجل وتفريغ %d سجل سابق لنفس اليوم فقط (مع الحفاظ على جميع الأيام الأخرى).', $result['report_date'], $result['imported'], $result['replaced'])
            : sprintf('تم الاستيراد التراكمي ليوم (%s) بنجاح: تم إضافة %d سجل جديد مع الحفاظ الكامل على جميع التقارير السابقة.', $result['report_date'], $result['imported']);

        return redirect()
            ->route('maintenance-deviations.index', ['view' => 'preventive'])
            ->with('status', $message);
    }

    public function storePreventive(Request $request): RedirectResponse
    {
        Gate::authorize('create', MaintenanceDeviation::class);

        $validated = $request->validate([
            'branch' => ['nullable', 'string', 'max:150'],
            'equipment_type' => ['nullable', 'string', 'max:150'],
            'equipment_code' => ['nullable', 'string', 'max:80'],
            'meter_reading' => ['nullable', 'string', 'max:50'],
            'items_text' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'report_date' => ['nullable', 'string', 'max:30'],
        ]);

        $this->preventiveService->create($validated);

        return redirect()
            ->route('maintenance-deviations.index', ['view' => 'preventive'])
            ->with('status', 'تم إضافة سجل انحراف الصيانة الوقائية بنجاح.');
    }

    public function destroyPreventive(PreventiveMaintenanceDeviation $preventiveMaintenanceDeviation): RedirectResponse
    {
        Gate::authorize('delete-deviations');

        $this->preventiveService->delete($preventiveMaintenanceDeviation);

        return redirect()
            ->route('maintenance-deviations.index', ['view' => 'preventive'])
            ->with('status', 'تم حذف السجل بنجاح.');
    }

    public function exportPreventive(FilterMaintenanceDeviationsRequest $request): StreamedResponse
    {
        if ($request->query('mode') === 'cumulative') {
            return $this->preventiveService->exportCumulativeExcel($request->filters());
        }

        return $this->preventiveService->exportExcel($request->filters());
    }

    public function templatePreventive(): StreamedResponse
    {
        Gate::authorize('viewAny', MaintenanceDeviation::class);

        return $this->preventiveService->downloadTemplate();
    }

    public function purgePreventive(): RedirectResponse
    {
        Gate::authorize('delete-deviations');

        $deleted = $this->preventiveService->purgeAll();

        return redirect()
            ->route('maintenance-deviations.index', ['view' => 'preventive'])
            ->with('status', $deleted > 0 ? "تم حذف جميع سجلات انحراف الصيانة الوقائية ({$deleted} سجل)." : 'الجدول فارغ بالفعل.');
    }
}
