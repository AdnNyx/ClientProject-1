<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\EligibilityStatus;
use App\Enums\SidewallCondition;
use App\Enums\VehicleCategory;
use App\Models\TireStandard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateTireStandardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', TireStandard::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'vehicle_category' => ['required', Rule::in(VehicleCategory::values())],
            'min_tread_depth_mm' => ['required', 'numeric', 'min:0.50', 'max:10.00'],
            'warning_tread_depth_mm' => ['required', 'numeric', 'gt:min_tread_depth_mm', 'max:15.00'],
            'min_pressure_psi' => ['required', 'numeric', 'min:15.00', 'max:150.00'],
            'max_pressure_psi' => ['required', 'numeric', 'gt:min_pressure_psi', 'max:180.00'],
            'pressure_tolerance_percent' => ['required', 'numeric', 'min:0.00', 'max:30.00'],
            'sidewall_rules' => ['required', 'array', 'min:5'],
            'sidewall_rules.*' => ['required', Rule::in(EligibilityStatus::values())],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $rules = $this->input('sidewall_rules', []);

            if (! is_array($rules)) {
                return;
            }

            foreach (SidewallCondition::values() as $code) {
                if (! array_key_exists($code, $rules)) {
                    $validator->errors()->add('sidewall_rules', "Aturan kondisi dinding ban '{$code}' wajib diisi.");
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'warning_tread_depth_mm.gt' => 'Ambang peringatan dini kedalaman tapak harus lebih besar dari batas minimum mutlak.',
            'max_pressure_psi.gt' => 'Tekanan angin maksimum harus lebih besar dari tekanan angin minimum.',
            'sidewall_rules.min' => 'Seluruh 5 aturan kondisi dinding ban wajib ditetapkan.',
        ];
    }
}
