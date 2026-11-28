<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EligibilityStatus;
use App\Enums\VehicleCategory;
use App\Models\Inspection;
use App\Models\TireStandard;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\SidewallRuleSeeder;
use Database\Seeders\TireStandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspectionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_can_submit_four_and_six_wheel_inspections_and_view_dashboard_and_history(): void
    {
        $petugas = User::factory()->create(['name' => 'Penguji Satu', 'nip_nrp' => '199201012020011001']);
        $this->seed([TireStandardSeeder::class, SidewallRuleSeeder::class]);

        $car = Vehicle::factory()->create([
            'test_number' => 'JKT-111111',
            'plate_number' => 'B 1111 PKB',
            'vehicle_category' => VehicleCategory::MOBIL_PENUMPANG,
            'axle_count' => 2,
            'tire_count' => 4,
        ]);

        $bus = Vehicle::factory()->create([
            'test_number' => 'JKT-222222',
            'plate_number' => 'B 2222 PKB',
            'vehicle_category' => VehicleCategory::BUS,
            'axle_count' => 2,
            'tire_count' => 6,
        ]);

        $this->actingAs($petugas)->get('/inspections/create')->assertOk();

        $resCar = $this->actingAs($petugas)->post('/inspections', [
            'vehicle_id' => $car->id,
            'pressure_unit' => 'PSI',
            'summary_notes' => 'Semua ban mobil penumpang dalam kondisi baik.',
            'tires' => [
                ['tire_position' => 'FL', 'pressure_value' => 33.0, 'tread_depth_mm' => 4.2, 'sidewall_condition' => 'normal', 'notes' => ''],
                ['tire_position' => 'FR', 'pressure_value' => 33.5, 'tread_depth_mm' => 4.1, 'sidewall_condition' => 'normal', 'notes' => ''],
                ['tire_position' => 'RL', 'pressure_value' => 34.0, 'tread_depth_mm' => 3.9, 'sidewall_condition' => 'normal', 'notes' => ''],
                ['tire_position' => 'RR', 'pressure_value' => 34.0, 'tread_depth_mm' => 3.8, 'sidewall_condition' => 'normal', 'notes' => ''],
            ],
        ]);

        $carInspection = Inspection::query()->where('vehicle_id', $car->id)->firstOrFail();
        $resCar->assertRedirect(route('inspections.report', $carInspection));
        $this->assertSame(EligibilityStatus::LAYAK, $carInspection->overall_status);
        $this->assertMatchesRegularExpression('/^PKB-\d{8}-0001$/', $carInspection->inspection_code);
        $this->assertCount(4, $carInspection->tireItems);
        $this->assertSame('30.00', $carInspection->standard_snapshot_json['min_pressure_psi']);

        // 6-wheel bus in kPa (689.48 kPa = 100.00 PSI), 1 tire sobek => TIDAK_LAYAK
        $resBus = $this->actingAs($petugas)->post('/inspections', [
            'vehicle_id' => $bus->id,
            'pressure_unit' => 'kPa',
            'summary_notes' => 'Ban belakang kanan luar sobek.',
            'tires' => [
                ['tire_position' => 'FL', 'pressure_value' => 689.48, 'tread_depth_mm' => 5.0, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'FR', 'pressure_value' => 689.48, 'tread_depth_mm' => 5.0, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'RL_IN', 'pressure_value' => 689.48, 'tread_depth_mm' => 4.8, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'RL_OUT', 'pressure_value' => 689.48, 'tread_depth_mm' => 4.8, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'RR_IN', 'pressure_value' => 689.48, 'tread_depth_mm' => 4.7, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'RR_OUT', 'pressure_value' => 689.48, 'tread_depth_mm' => 4.5, 'sidewall_condition' => 'sobek'],
            ],
        ]);

        $busInspection = Inspection::query()->where('vehicle_id', $bus->id)->firstOrFail();
        $resBus->assertRedirect(route('inspections.report', $busInspection));
        $this->assertSame(EligibilityStatus::TIDAK_LAYAK, $busInspection->overall_status);
        $this->assertMatchesRegularExpression('/^PKB-\d{8}-0002$/', $busInspection->inspection_code);
        $this->assertCount(6, $busInspection->tireItems);

        // Multi-filter history check
        $this->actingAs($petugas)
            ->get('/inspections?status=TIDAK_LAYAK&search=B+2222+PKB')
            ->assertOk()
            ->assertSee($busInspection->inspection_code)
            ->assertDontSee($carInspection->inspection_code);

        // Dashboard metrics accuracy
        $this->actingAs($petugas)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee($carInspection->inspection_code)
            ->assertSee($busInspection->inspection_code);
    }

    public function test_invalid_inputs_duplicate_positions_and_double_submit_are_rejected(): void
    {
        $petugas = User::factory()->create();
        $this->seed([TireStandardSeeder::class, SidewallRuleSeeder::class]);

        $vehicle = Vehicle::factory()->create([
            'vehicle_category' => VehicleCategory::MOBIL_PENUMPANG,
            'axle_count' => 2,
            'tire_count' => 4,
        ]);

        // Duplicate tire position + negative value + extreme tread depth
        $invalid = $this->actingAs($petugas)->from('/inspections/create')->post('/inspections', [
            'vehicle_id' => $vehicle->id,
            'pressure_unit' => 'PSI',
            'tires' => [
                ['tire_position' => 'FL', 'pressure_value' => -5, 'tread_depth_mm' => 35, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'FL', 'pressure_value' => 32, 'tread_depth_mm' => 4, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'RL', 'pressure_value' => 32, 'tread_depth_mm' => 4, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'RR', 'pressure_value' => 32, 'tread_depth_mm' => 4, 'sidewall_condition' => 'normal'],
            ],
        ]);

        $invalid->assertSessionHasErrors(['tires.0.tire_position', 'tires.1.tire_position', 'tires.0.pressure_value', 'tires.0.tread_depth_mm']);

        // Valid payload once -> succeeds
        $payload = [
            'vehicle_id' => $vehicle->id,
            'pressure_unit' => 'PSI',
            'summary_notes' => 'Uji awal',
            'tires' => [
                ['tire_position' => 'FL', 'pressure_value' => 32.0, 'tread_depth_mm' => 4.0, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'FR', 'pressure_value' => 32.0, 'tread_depth_mm' => 4.0, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'RL', 'pressure_value' => 32.0, 'tread_depth_mm' => 4.0, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'RR', 'pressure_value' => 32.0, 'tread_depth_mm' => 4.0, 'sidewall_condition' => 'normal'],
            ],
        ];
        $this->actingAs($petugas)->post('/inspections', $payload)->assertRedirect();

        // Immediate identical double-submit within 30s -> rejected safely
        $doubleSubmit = $this->actingAs($petugas)->from('/inspections/create')->post('/inspections', $payload);
        $doubleSubmit->assertRedirect('/inspections/create');
        $doubleSubmit->assertSessionHas('error');
        $this->assertSame(1, Inspection::query()->where('vehicle_id', $vehicle->id)->count());
    }

    public function test_missing_tire_standard_rolls_back_and_displays_error_message(): void
    {
        $petugas = User::factory()->create();
        $this->seed([SidewallRuleSeeder::class]);
        TireStandard::query()->delete();

        $vehicle = Vehicle::factory()->create([
            'vehicle_category' => VehicleCategory::KERETA_GANDENGAN,
            'axle_count' => 2,
            'tire_count' => 6,
        ]);

        $response = $this->actingAs($petugas)->from('/inspections/create')->post('/inspections', [
            'vehicle_id' => $vehicle->id,
            'pressure_unit' => 'PSI',
            'tires' => [
                ['tire_position' => 'FL', 'pressure_value' => 100, 'tread_depth_mm' => 4.0, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'FR', 'pressure_value' => 100, 'tread_depth_mm' => 4.0, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'RL_IN', 'pressure_value' => 100, 'tread_depth_mm' => 4.0, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'RL_OUT', 'pressure_value' => 100, 'tread_depth_mm' => 4.0, 'sidewall_condition' => 'normal'],
            ],
        ]);

        $response->assertRedirect('/inspections/create');
        $response->assertSessionHas('error');
        $this->assertSame(0, Inspection::query()->count());
    }
}
