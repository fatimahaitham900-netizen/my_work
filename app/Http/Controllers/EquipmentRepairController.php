<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesModuleSpreadsheetImport;
use App\Http\Requests\EquipmentRepairs\FilterEquipmentRepairsRequest;
use App\Http\Requests\EquipmentRepairs\StoreEquipmentRepairRequest;
use App\Http\Requests\EquipmentRepairs\UpdateEquipmentRepairRequest;
use App\Models\EquipmentRepair;
use App\Services\EquipmentRepairService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EquipmentRepairController extends Controller
{
    use HandlesModuleSpreadsheetImport;

    public function __construct(
        private readonly EquipmentRepairService $service,
    ) {}

    protected function importModuleKey(): string
    {
        return 'equipment-repairs';
    }

    protected function importModelClass(): string
    {
        return EquipmentRepair::class;
    }

    /**
     * @return array<string, mixed>
     */
    protected function importContext(Request $request): array
    {
        return [
            'report_month' => $request->input('report_month'),
        ];
    }

    public function index(FilterEquipmentRepairsRequest $request): View|JsonResponse
    {
        $filters = $request->filters();
        $activeView = match ($filters['view'] ?? 'list') {
            'top_equipment' => 'top_equipment',
            'recurring_faults' => 'recurring_faults',
            'technical_reports' => 'technical_reports',
            'heavy_faults' => 'heavy_faults',
            default => 'list',
        };

        $records = $this->service->paginate($filters);
        $kpis = $this->service->kpis($filters);
        $topEquipment = $this->service->topBrokenEquipmentAnalytics($filters);
        $recurringFaults = $this->service->recurringFaultsAnalytics($filters);
        $technicalReport = $this->service->technicalReportAnalytics($filters);
        $heavyFaults = $this->service->heavyFaultsAnalytics($filters);

        if ($request->header('X-Partial') === 'true' || $request->expectsJson()) {
            $partialView = match ($activeView) {
                'top_equipment' => 'modules.equipment-repairs._top_equipment',
                'recurring_faults' => 'modules.equipment-repairs._recurring_faults',
                'technical_reports' => 'modules.equipment-repairs._technical_reports',
                'heavy_faults' => 'modules.equipment-repairs._heavy_faults',
                default => 'modules.equipment-repairs._table',
            };

            return response()->json([
                'kpis' => $kpis,
                'table_html' => view($partialView, [
                    'records' => $records,
                    'topEquipment' => $topEquipment,
                    'recurringFaults' => $recurringFaults,
                    'technicalReport' => $technicalReport,
                    'heavyFaults' => $heavyFaults,
                    'filters' => $filters,
                ])->render(),
                'export_url' => route('equipment-repairs.export', array_filter($filters, static fn (mixed $v): bool => $v !== null && $v !== '')),
                'total' => $records->total(),
            ]);
        }

        return view('modules.equipment-repairs.index', [
            'records' => $records,
            'kpis' => $kpis,
            'filters' => $filters,
            'activeView' => $activeView,
            'topEquipment' => $topEquipment,
            'recurringFaults' => $recurringFaults,
            'technicalReport' => $technicalReport,
            'heavyFaults' => $heavyFaults,
            'options' => $this->service->filterOptions(),
        ]);
    }

    public function show(Request $request, EquipmentRepair $equipmentRepair): JsonResponse
    {
        Gate::authorize('view', $equipmentRepair);

        return response()->json(
            $this->service->detailPayload(
                $equipmentRepair,
                (bool) $request->user()?->canViewAuditLogs(),
            ),
        );
    }

    public function store(StoreEquipmentRepairRequest $request): JsonResponse|RedirectResponse
    {
        $record = $this->service->create($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'تمت إضافة سجل الإصلاح بنجاح',
                'data' => $record,
            ], 201);
        }

        return redirect()
            ->route('equipment-repairs.index')
            ->with('status', 'تمت إضافة سجل الإصلاح بنجاح');
    }

    public function update(UpdateEquipmentRepairRequest $request, EquipmentRepair $equipmentRepair): JsonResponse|RedirectResponse
    {
        $record = $this->service->update($equipmentRepair, $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'تم تحديث سجل الإصلاح بنجاح',
                'data' => $record,
            ]);
        }

        return redirect()
            ->route('equipment-repairs.index')
            ->with('status', 'تم تحديث سجل الإصلاح بنجاح');
    }

    public function destroy(EquipmentRepair $equipmentRepair): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $equipmentRepair);

        $this->service->delete($equipmentRepair);

        return response()->json([
            'message' => 'تم حذف السجل بنجاح',
        ]);
    }

    public function export(FilterEquipmentRepairsRequest $request): StreamedResponse
    {
        return $this->service->exportCsv($request->filters());
    }

    public function printTechnicalReport(FilterEquipmentRepairsRequest $request): View
    {
        $filters = $request->filters();

        return view('modules.equipment-repairs.print-technical-report', [
            'title' => 'التقرير الفني الشامل لإصلاح المعدات والسيارات',
            'technicalReport' => $this->service->technicalReportAnalytics($filters),
            'topEquipment' => $this->service->topBrokenEquipmentAnalytics($filters),
            'filters' => $filters,
        ]);
    }
}
