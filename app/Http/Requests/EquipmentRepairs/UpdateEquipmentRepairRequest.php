<?php

declare(strict_types=1);

namespace App\Http\Requests\EquipmentRepairs;

use App\Models\EquipmentRepair;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEquipmentRepairRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var EquipmentRepair $record */
        $record = $this->route('equipmentRepair');

        return (bool) $this->user()?->can('update', $record);
    }

    protected function prepareForValidation(): void
    {
        $report = $this->filled('repair_report') ? trim((string) $this->input('repair_report')) : null;
        $category = $this->filled('fault_category')
            ? trim((string) $this->input('fault_category'))
            : EquipmentRepair::classifyFault($report);

        $this->merge([
            'branch' => $this->filled('branch') ? trim((string) $this->input('branch')) : null,
            'site_location' => $this->filled('site_location') ? trim((string) $this->input('site_location')) : null,
            'equipment_code' => $this->filled('equipment_code') ? strtoupper(trim((string) $this->input('equipment_code'))) : null,
            'reported_at' => $this->filled('reported_at') ? trim((string) $this->input('reported_at')) : null,
            'report_month' => $this->filled('report_month') ? trim((string) $this->input('report_month')) : '2026-10',
            'repair_cost' => $this->filled('repair_cost') ? (float) $this->input('repair_cost') : 0,
            'fault_category' => $category,
            'repair_report' => $report,
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'branch' => ['nullable', 'string', 'max:120'],
            'site_location' => ['nullable', 'string', 'max:220'],
            'equipment_code' => ['nullable', 'string', 'max:80'],
            'reported_at' => ['nullable', 'date'],
            'report_month' => ['nullable', 'string', 'max:20'],
            'repair_cost' => ['nullable', 'numeric', 'min:0'],
            'fault_category' => ['nullable', 'string', 'max:120'],
            'repair_report' => ['nullable', 'string', 'max:5000'],
        ];
    }
}

