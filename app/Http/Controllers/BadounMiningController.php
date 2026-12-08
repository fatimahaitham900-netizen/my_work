<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\BadounMiningService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BadounMiningController extends Controller
{
    public function __construct(
        private readonly BadounMiningService $service,
    ) {}

    public function index(Request $request): View
    {
        $data = $this->service->buildDashboard($request->only([
            'unit',
            'branch',
            'status',
            'equipment_type',
            'search',
        ]));

        return view('modules.badoun-mining.index', $data);
    }

    public function export(Request $request): Response
    {
        $data = $this->service->buildDashboard($request->only([
            'unit',
            'branch',
            'status',
            'equipment_type',
            'search',
        ]));

        $filename = 'معدات_شركة_بادون_للتعدين_'.now()->format('Y-m-d').'.xls';

        $html = view('modules.badoun-mining.export-excel', $data)->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }
}

