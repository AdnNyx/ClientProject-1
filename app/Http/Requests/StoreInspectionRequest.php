<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\SidewallCondition;
use App\Enums\TirePosition;
use App\Models\Inspection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Inspection::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxPressure = $this->input('pressure_unit') === 'kPa' ? '1380' : '200';

        return [
            'vehicle_id' => [
                'required',
                'integer',
                Rule::exists('vehicles', 'id')->whereNull('deleted_at'),
            ],
            'pressure_unit' => ['required', Rule::in(['PSI', 'kPa'])],
            'summary_notes' => ['nullable', 'string', 'max:1000'],
            'tires' => ['required', 'array', 'min:4', 'max:18'],
            'tires.*.tire_position' => ['required', 'distinct', Rule::in(TirePosition::values())],
            'tires.*.pressure_value' => ['required', 'numeric', 'min:0', 'max:'.$maxPressure],
            'tires.*.tread_depth_mm' => ['required', 'numeric', 'min:0', 'max:30'],
            'tires.*.sidewall_condition' => ['required', Rule::in(SidewallCondition::values())],
            'tires.*.notes' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'vehicle_id.required' => 'Kendaraan yang diuji wajib dipilih.',
            'vehicle_id.exists' => 'Kendaraan yang dipilih tidak ditemukan atau sudah diarsipkan.',
            'pressure_unit.required' => 'Satuan tekanan angin wajib dipilih.',
            'pressure_unit.in' => 'Satuan tekanan angin harus PSI atau kPa.',
            'tires.required' => 'Data pengukuran ban wajib diisi.',
            'tires.min' => 'Minimal 4 posisi ban wajib diperiksa dalam satu sesi pengujian.',
            'tires.*.tire_position.required' => 'Kode posisi ban wajib ditentukan.',
            'tires.*.tire_position.distinct' => 'Terdapat duplikasi posisi roda dalam satu sesi pengujian.',
            'tires.*.pressure_value.required' => 'Nilai tekanan angin ban wajib diisi.',
            'tires.*.pressure_value.min' => 'Tekanan angin ban tidak boleh bernilai negatif.',
            'tires.*.pressure_value.max' => 'Tekanan angin melebihi batas wajar alat ukur (maks 200 PSI atau 1380 kPa).',
            'tires.*.tread_depth_mm.required' => 'Kedalaman tapak ban (mm) wajib diisi.',
            'tires.*.tread_depth_mm.min' => 'Kedalaman tapak ban tidak boleh bernilai negatif.',
            'tires.*.tread_depth_mm.max' => 'Kedalaman tapak ban melebihi batas wajar (maks 30.00 mm).',
            'tires.*.sidewall_condition.required' => 'Kondisi dinding samping ban wajib dipilih.',
        ];
    }
}
