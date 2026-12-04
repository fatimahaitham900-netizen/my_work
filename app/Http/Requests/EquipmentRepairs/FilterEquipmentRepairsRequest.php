<?php

declare(strict_types=1);

namespace App\Http\Requests\EquipmentRepairs;

use App\Models\EquipmentRepair;
use Illuminate\Foundation\Http\FormRequest;

class FilterEquipmentRepairsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('viewAny', EquipmentRepair::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'view' => ['nullable', 'in:list,top_equipment,recurring_faults,technical_reports,heavy_faults'],
            'section' => ['nullable', 'in:categories,equipment'],
            'search' => ['nullable', 'string', 'max:150'],
            'branch' => ['nullable', 'string', 'max:120'],
            'site_location' => ['nullable', 'string', 'max:220'],
            'fault_category' => ['nullable', 'string', 'max:120'],
            'equipment_code' => ['nullable', 'string', 'max:80'],
            'report_month' => ['nullable', 'string', 'max:20'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return $this->validated();
    }
}
