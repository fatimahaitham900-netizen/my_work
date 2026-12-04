<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\HeavyOverhauls\FilterHeavyOverhaulsRequest;
use App\Services\HeavyOverhaulService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HeavyOverhaulController extends Controller
{
    public function __construct(
        private readonly HeavyOverhaulService $service,
    ) {}

    public function index(FilterHeavyOverhaulsRequest $request): View|JsonResponse
    {
        $filters = $request->filters();
        $activeView = match ($filters['view'] ?? 'all') {
            'workshops' => 'workshops',
            'repairs' => 'repairs',
            'summary' => 'summary',
            default => 'all',
        };

        $records = $this->service->queryRecords($filters);
        $kpis = $this->service->kpis($filters);
        $summary = $this->service->summaryAnalytics($filters);

        if ($request->header('X-Partial') === 'true' || $request->expectsJson()) {
            $partialView = $activeView === 'summary'
                ? 'modules.heavy-overhauls._summary'
                : 'modules.heavy-overhauls._table';

            return response()->json([
                'kpis' => $kpis,
                'table_html' => view($partialView, [
                    'records' => $records,
                    'summary' => $summary,
                    'activeView' => $activeView,
                    'filters' => $filters,
                ])->render(),
                'export_url' => route('heavy-overhauls.export', array_filter($filters, static fn (mixed $v): bool => $v !== null && $v !== '')),
                'total' => $records->count(),
            ]);
        }

        return view('modules.heavy-overhauls.index', [
            'records' => $records,
            'kpis' => $kpis,
            'summary' => $summary,
            'filters' => $filters,
            'activeView' => $activeView,
            'options' => $this->service->filterOptions(),
        ]);
    }

    public function export(FilterHeavyOverhaulsRequest $request): StreamedResponse
    {
        return $this->service->exportExcel($request->filters());
    }

    public function print(FilterHeavyOverhaulsRequest $request): View
    {
        $filters = $request->filters();

        return view('modules.heavy-overhauls.print', [
            'title' => 'تقرير عمرات المكائن وتوضيب الجيرات (الأعطال الثقيلة)',
            'records' => $this->service->queryRecords($filters),
            'kpis' => $this->service->kpis($filters),
            'summary' => $this->service->summaryAnalytics($filters),
            'filters' => $filters,
        ]);
    }
}
