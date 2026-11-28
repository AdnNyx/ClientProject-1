<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\VehicleCategory;
use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Vehicle::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'test_number' => strtoupper(trim((string) $this->input('test_number', ''))),
            'plate_number' => strtoupper((string) preg_replace('/\s+/', ' ', trim((string) $this->input('plate_number', '')))),
            'chassis_number' => strtoupper(trim((string) $this->input('chassis_number', ''))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxYear = now()->year + 1;

        return [
            'test_number' => ['required', 'string', 'max:40', 'unique:vehicles,test_number'],
            'plate_number' => ['required', 'string', 'max:20', 'unique:vehicles,plate_number'],
            'chassis_number' => ['required', 'string', 'max:50', 'unique:vehicles,chassis_number'],
            'vehicle_category' => ['required', Rule::in(VehicleCategory::values())],
            'brand' => ['required', 'string', 'max:60'],
            'model' => ['required', 'string', 'max:80'],
            'manufacture_year' => ['required', 'integer', 'min:1970', 'max:'.$maxYear],
            'axle_count' => ['required', 'integer', 'min:2', 'max:6'],
            'tire_count' => ['required', 'integer', 'min:4', 'max:18'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'test_number.required' => 'Nomor Uji Berkala (KIR) wajib diisi.',
            'test_number.unique' => 'Nomor Uji (KIR) sudah terdaftar di sistem.',
            'plate_number.required' => 'Nomor Polisi (TNKB) wajib diisi.',
            'plate_number.unique' => 'Nomor Polisi sudah terdaftar di sistem.',
            'chassis_number.required' => 'Nomor Rangka (VIN) wajib diisi.',
            'chassis_number.unique' => 'Nomor Rangka sudah terdaftar di sistem.',
            'vehicle_category.required' => 'Kategori kendaraan wajib dipilih.',
            'brand.required' => 'Merek kendaraan wajib diisi.',
            'model.required' => 'Tipe/model kendaraan wajib diisi.',
            'manufacture_year.required' => 'Tahun pembuatan wajib diisi.',
            'axle_count.min' => 'Jumlah sumbu minimal 2.',
            'tire_count.min' => 'Jumlah ban terpasang minimal 4.',
        ];
    }
}
