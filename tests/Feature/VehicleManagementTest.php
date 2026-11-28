<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EligibilityStatus;
use App\Enums\VehicleCategory;
use App\Models\Inspection;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_can_create_update_and_search_vehicles_with_normalization(): void
    {
        $petugas = User::factory()->create();

        $response = $this->actingAs($petugas)->post('/vehicles', [
            'test_number' => '  jkt-900011 ',
            'plate_number' => ' b   4455   pkb ',
            'chassis_number' => ' mhka1234567890 ',
            'vehicle_category' => VehicleCategory::MOBIL_PENUMPANG->value,
            'brand' => 'Toyota',
            'model' => 'Innova Zenix',
            'manufacture_year' => 2024,
            'axle_count' => 2,
            'tire_count' => 4,
        ]);

        $response->assertRedirect('/vehicles');

        $vehicle = Vehicle::query()->firstOrFail();
        $this->assertSame('JKT-900011', $vehicle->test_number);
        $this->assertSame('B 4455 PKB', $vehicle->plate_number);
        $this->assertSame('MHKA1234567890', $vehicle->chassis_number);

        $duplicate = $this->actingAs($petugas)->post('/vehicles', [
            'test_number' => 'JKT-900011',
            'plate_number' => 'B 9999 XX',
            'chassis_number' => 'MHKA0000000000',
            'vehicle_category' => VehicleCategory::MOBIL_PENUMPANG->value,
            'brand' => 'Honda',
            'model' => 'BR-V',
            'manufacture_year' => 2024,
            'axle_count' => 2,
            'tire_count' => 4,
        ]);
        $duplicate->assertSessionHasErrors('test_number');

        $searchResult = $this->actingAs($petugas)->get('/vehicles?search=B+4455+PKB');
        $searchResult->assertOk();
        $searchResult->assertSee('JKT-900011');
    }

    public function test_admin_can_soft_delete_unused_vehicle_but_cannot_delete_inspected_vehicle(): void
    {
        $admin = User::factory()->admin()->create();
        $petugas = User::factory()->create();

        $unusedVehicle = Vehicle::factory()->create(['plate_number' => 'B 1111 AAA']);
        $inspectedVehicle = Vehicle::factory()->create(['plate_number' => 'B 2222 BBB']);

        Inspection::query()->create([
            'inspection_code' => 'PKB-20261127-0001',
            'vehicle_id' => $inspectedVehicle->id,
            'inspector_id' => $petugas->id,
            'inspected_at' => now(),
            'overall_status' => EligibilityStatus::LAYAK,
            'summary_notes' => 'Normal',
            'standard_snapshot_json' => ['min_tread_depth_mm' => '1.00'],
        ]);

        $this->actingAs($admin)->delete("/vehicles/{$unusedVehicle->id}")
            ->assertRedirect('/vehicles')
            ->assertSessionHas('success');
        $this->assertSoftDeleted('vehicles', ['id' => $unusedVehicle->id]);

        $blockedDelete = $this->actingAs($admin)->delete("/vehicles/{$inspectedVehicle->id}");
        $blockedDelete->assertRedirect('/vehicles');
        $blockedDelete->assertSessionHas('error');
        $this->assertNotSoftDeleted('vehicles', ['id' => $inspectedVehicle->id]);
    }
}
