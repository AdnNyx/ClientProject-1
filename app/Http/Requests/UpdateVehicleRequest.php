<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\VehicleCategory;
use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Vehicle|null $vehicle */
        $vehicle = $this->route('vehicle');

        return $vehicle !== null && ($this->user()?->can('update', $vehicle) ?? false);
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
        /** @var Vehicle $vehicle */
        $vehicle = $this->route('vehicle');
        $maxYear = now()->year + 1;

        return [
            'test_number' => ['required', 'string', 'max:40', Rule::unique('vehicles', 'test_number')->ignore($vehicle->id)],
            'plate_number' => ['required', 'string', 'max:20', Rule::unique('vehicles', 'plate_number')->ignore($vehicle->id)],
            'chassis_number' => ['required', 'string', 'max:50', Rule::unique('vehicles', 'chassis_number')->ignore($vehicle->id)],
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
            'test_number.unique' => 'Nomor Uji (KIR) sudah digunakan kendaraan lain.',
            'plate_number.required' => 'Nomor Polisi (TNKB) wajib diisi.',
            'plate_number.unique' => 'Nomor Polisi sudah digunakan kendaraan lain.',
            'chassis_number.required' => 'Nomor Rangka (VIN) wajib diisi.',
            'chassis_number.unique' => 'Nomor Rangka sudah digunakan kendaraan lain.',
        ];
    }
}
