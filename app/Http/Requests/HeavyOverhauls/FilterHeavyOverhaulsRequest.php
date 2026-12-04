<?php

declare(strict_types=1);

namespace App\Http\Requests\HeavyOverhauls;

use App\Models\EquipmentRepair;
use Illuminate\Foundation\Http\FormRequest;

class FilterHeavyOverhaulsRequest extends FormRequest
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
            'view' => ['nullable', 'in:all,workshops,repairs,summary'],
            'search' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:120'],
            'workshop' => ['nullable', 'string', 'max:180'],
            'report_month' => ['nullable', 'string', 'max:30'],
            'source' => ['nullable', 'in:workshop,repair'],
            'equipment_code' => ['nullable', 'string', 'max:80'],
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
