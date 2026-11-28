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

class ReportGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_preserves_historical_snapshot_and_inactive_inspector_details_and_streams_valid_pdf(): void
    {
        $admin = User::factory()->admin()->create();
        $petugas = User::factory()->create([
            'name' => 'Penguji Historis',
            'nip_nrp' => '198812122015031009',
            'is_active' => true,
        ]);

        $this->seed([TireStandardSeeder::class, SidewallRuleSeeder::class]);

        $vehicle = Vehicle::factory()->create([
            'test_number' => 'JKT-777777',
            'plate_number' => 'B 7777 PKB',
            'vehicle_category' => VehicleCategory::MOBIL_PENUMPANG,
            'axle_count' => 2,
            'tire_count' => 4,
        ]);

        // Tread 1.80 mm is >= 1.60 mm warning threshold => LAYAK under initial standard
        $this->actingAs($petugas)->post('/inspections', [
            'vehicle_id' => $vehicle->id,
            'pressure_unit' => 'PSI',
            'summary_notes' => 'Pengujian berkala semester 1.',
            'tires' => [
                ['tire_position' => 'FL', 'pressure_value' => 32.0, 'tread_depth_mm' => 1.80, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'FR', 'pressure_value' => 32.0, 'tread_depth_mm' => 2.50, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'RL', 'pressure_value' => 32.0, 'tread_depth_mm' => 2.50, 'sidewall_condition' => 'normal'],
                ['tire_position' => 'RR', 'pressure_value' => 32.0, 'tread_depth_mm' => 2.50, 'sidewall_condition' => 'normal'],
            ],
        ])->assertRedirect();

        $inspection = Inspection::query()->firstOrFail();
        $this->assertSame(EligibilityStatus::LAYAK, $inspection->overall_status);

        // Admin raises standard min_tread_depth_mm to 2.00 mm later AND deactivates inspector
        TireStandard::query()
            ->where('vehicle_category', VehicleCategory::MOBIL_PENUMPANG)
            ->update([
                'min_tread_depth_mm' => 2.00,
                'warning_tread_depth_mm' => 2.50,
            ]);

        $petugas->update(['is_active' => false]);

        // Historical report still reflects original snapshot (1.00 / 1.60 mm), LAYAK status, and inspector NIP
        $reportResponse = $this->actingAs($admin)->get(route('inspections.report', $inspection));
        $reportResponse->assertOk()
            ->assertSee($inspection->inspection_code)
            ->assertSee('1.00 mm')
            ->assertSee('1.60 mm')
            ->assertSee('LAYAK')
            ->assertSee('Penguji Historis')
            ->assertSee('198812122015031009');

        // Detail page also renders cleanly
        $this->actingAs($admin)->get(route('inspections.show', $inspection))
            ->assertOk()
            ->assertSee($inspection->inspection_code);

        // PDF endpoint returns valid application/pdf
        $pdfResponse = $this->actingAs($admin)->get(route('inspections.report.pdf', $inspection));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());

        // Policy forbids updating or deleting historical inspection
        $this->assertFalse($admin->can('update', $inspection));
        $this->assertFalse($admin->can('delete', $inspection));
    }
}
