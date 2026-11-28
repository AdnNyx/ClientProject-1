<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\VehicleCategory;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $vehicles = [
            [
                'test_number' => 'JKT-20260001',
                'plate_number' => 'B 1420 PKB',
                'chassis_number' => 'MHKM5EA3JKJ001122',
                'vehicle_category' => VehicleCategory::MOBIL_PENUMPANG,
                'brand' => 'Toyota',
                'model' => 'HiAce Commuter',
                'manufacture_year' => 2022,
                'axle_count' => 2,
                'tire_count' => 4,
            ],
            [
                'test_number' => 'JKT-20260002',
                'plate_number' => 'B 7890 TJA',
                'chassis_number' => 'MHMOH1626PK004411',
                'vehicle_category' => VehicleCategory::BUS,
                'brand' => 'Mercedes-Benz',
                'model' => 'OH 1626',
                'manufacture_year' => 2023,
                'axle_count' => 2,
                'tire_count' => 6,
            ],
            [
                'test_number' => 'JKT-20260003',
                'plate_number' => 'B 9104 UXT',
                'chassis_number' => 'MJEC1JG43N5098765',
                'vehicle_category' => VehicleCategory::MOBIL_BARANG,
                'brand' => 'Hino',
                'model' => 'Dutro 130 HD',
                'manufacture_year' => 2021,
                'axle_count' => 2,
                'tire_count' => 6,
            ],
            [
                'test_number' => 'JKT-20260004',
                'plate_number' => 'B 9455 KGD',
                'chassis_number' => 'MHCFVZ34PMK002210',
                'vehicle_category' => VehicleCategory::MOBIL_BARANG,
                'brand' => 'Mitsubishi Fuso',
                'model' => 'Canter FE 74 HD',
                'manufacture_year' => 2024,
                'axle_count' => 2,
                'tire_count' => 6,
            ],
            [
                'test_number' => 'JKT-20260005',
                'plate_number' => 'B 9981 TRL',
                'chassis_number' => 'MHITR40FTPK007788',
                'vehicle_category' => VehicleCategory::KERETA_GANDENGAN,
                'brand' => 'Patria',
                'model' => 'Flatbed Trailer 20ft',
                'manufacture_year' => 2020,
                'axle_count' => 2,
                'tire_count' => 6,
            ],
        ];

        foreach ($vehicles as $payload) {
            Vehicle::query()->updateOrCreate(
                ['test_number' => $payload['test_number']],
                $payload
            );
        }
    }
}
