<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\VehicleCategory;
use App\Models\TireStandard;
use App\Models\User;
use Illuminate\Database\Seeder;

class TireStandardSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('username', 'admin')->first();

        $standards = [
            [
                'vehicle_category' => VehicleCategory::MOBIL_PENUMPANG,
                'min_tread_depth_mm' => 1.00,
                'warning_tread_depth_mm' => 1.60,
                'min_pressure_psi' => 30.00,
                'max_pressure_psi' => 36.00,
                'pressure_tolerance_percent' => 10.00,
            ],
            [
                'vehicle_category' => VehicleCategory::BUS,
                'min_tread_depth_mm' => 1.00,
                'warning_tread_depth_mm' => 2.00,
                'min_pressure_psi' => 95.00,
                'max_pressure_psi' => 115.00,
                'pressure_tolerance_percent' => 10.00,
            ],
            [
                'vehicle_category' => VehicleCategory::MOBIL_BARANG,
                'min_tread_depth_mm' => 1.00,
                'warning_tread_depth_mm' => 2.00,
                'min_pressure_psi' => 90.00,
                'max_pressure_psi' => 120.00,
                'pressure_tolerance_percent' => 10.00,
            ],
            [
                'vehicle_category' => VehicleCategory::KERETA_GANDENGAN,
                'min_tread_depth_mm' => 1.00,
                'warning_tread_depth_mm' => 2.00,
                'min_pressure_psi' => 95.00,
                'max_pressure_psi' => 120.00,
                'pressure_tolerance_percent' => 10.00,
            ],
        ];

        foreach ($standards as $payload) {
            TireStandard::query()->updateOrCreate(
                [
                    'vehicle_category' => $payload['vehicle_category'],
                    'is_active' => true,
                ],
                [
                    ...$payload,
                    'is_active' => true,
                    'updated_by' => $admin?->id,
                ]
            );
        }
    }
}
