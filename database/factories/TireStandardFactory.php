<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\VehicleCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TireStandard>
 */
class TireStandardFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vehicle_category' => VehicleCategory::MOBIL_PENUMPANG,
            'min_tread_depth_mm' => 1.00,
            'warning_tread_depth_mm' => 1.60,
            'min_pressure_psi' => 30.00,
            'max_pressure_psi' => 36.00,
            'pressure_tolerance_percent' => 10.00,
            'is_active' => true,
            'updated_by' => User::factory()->admin(),
        ];
    }
}
