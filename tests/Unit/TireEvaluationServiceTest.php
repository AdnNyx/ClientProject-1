<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\EligibilityStatus;
use App\Enums\SidewallCondition;
use App\Enums\TirePosition;
use App\Enums\VehicleCategory;
use App\Models\TireStandard;
use App\Services\TireEvaluationService;
use PHPUnit\Framework\TestCase;

class TireEvaluationServiceTest extends TestCase
{
    private TireEvaluationService $service;
    private TireStandard $standard;

    /** @var array<string, array{label: string, resulting_status: EligibilityStatus}> */
    private array $sidewallRules;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new TireEvaluationService();
        $this->standard = new TireStandard([
            'vehicle_category' => VehicleCategory::MOBIL_PENUMPANG,
            'min_tread_depth_mm' => '1.00',
            'warning_tread_depth_mm' => '1.60',
            'min_pressure_psi' => '30.00',
            'max_pressure_psi' => '35.00',
            'pressure_tolerance_percent' => '10.00',
            'is_active' => true,
        ]);

        $this->sidewallRules = [
            SidewallCondition::NORMAL->value => ['label' => 'Normal', 'resulting_status' => EligibilityStatus::LAYAK],
            SidewallCondition::RETAK->value => ['label' => 'Retak Halus', 'resulting_status' => EligibilityStatus::PERLU_PERHATIAN],
            SidewallCondition::AUS_TIDAK_MERATA->value => ['label' => 'Aus Tidak Merata', 'resulting_status' => EligibilityStatus::PERLU_PERHATIAN],
            SidewallCondition::BENJOL->value => ['label' => 'Benjol', 'resulting_status' => EligibilityStatus::TIDAK_LAYAK],
            SidewallCondition::SOBEK->value => ['label' => 'Sobek', 'resulting_status' => EligibilityStatus::TIDAK_LAYAK],
        ];
    }

    public function test_tread_depth_boundary_values(): void
    {
        $this->assertSame(EligibilityStatus::TIDAK_LAYAK, $this->service->evaluateTreadDepth(0.99, $this->standard)['status']);
        $this->assertSame(EligibilityStatus::PERLU_PERHATIAN, $this->service->evaluateTreadDepth(1.00, $this->standard)['status']);
        $this->assertSame(EligibilityStatus::PERLU_PERHATIAN, $this->service->evaluateTreadDepth(1.59, $this->standard)['status']);
        $this->assertSame(EligibilityStatus::LAYAK, $this->service->evaluateTreadDepth(1.60, $this->standard)['status']);
        $this->assertSame(EligibilityStatus::LAYAK, $this->service->evaluateTreadDepth(5.25, $this->standard)['status']);
    }

    public function test_pressure_boundary_and_tolerance_zones(): void
    {
        // min=30.00, max=35.00, tol=10% => low_tol=27.00, high_tol=38.50
        $this->assertSame(EligibilityStatus::TIDAK_LAYAK, $this->service->evaluatePressure(26.99, $this->standard)['status']);
        $this->assertSame(EligibilityStatus::PERLU_PERHATIAN, $this->service->evaluatePressure(27.00, $this->standard)['status']);
        $this->assertSame(EligibilityStatus::PERLU_PERHATIAN, $this->service->evaluatePressure(29.99, $this->standard)['status']);
        $this->assertSame(EligibilityStatus::LAYAK, $this->service->evaluatePressure(30.00, $this->standard)['status']);
        $this->assertSame(EligibilityStatus::LAYAK, $this->service->evaluatePressure(35.00, $this->standard)['status']);
        $this->assertSame(EligibilityStatus::PERLU_PERHATIAN, $this->service->evaluatePressure(35.01, $this->standard)['status']);
        $this->assertSame(EligibilityStatus::PERLU_PERHATIAN, $this->service->evaluatePressure(38.50, $this->standard)['status']);
        $this->assertSame(EligibilityStatus::TIDAK_LAYAK, $this->service->evaluatePressure(38.51, $this->standard)['status']);
    }

    public function test_sidewall_worst_case_dominates_normal_measurements(): void
    {
        $bulging = $this->service->evaluateItem([
            'tire_position' => TirePosition::FL->value,
            'pressure_value' => 32.00,
            'tread_depth_mm' => 4.50,
            'sidewall_condition' => SidewallCondition::BENJOL->value,
        ], 'PSI', $this->standard, $this->sidewallRules);

        $this->assertSame(EligibilityStatus::TIDAK_LAYAK, $bulging['item_status']);
        $this->assertStringContainsString('Benjol', (string) $bulging['evaluation_notes']);

        $cracked = $this->service->evaluateItem([
            'tire_position' => TirePosition::FR->value,
            'pressure_value' => 32.00,
            'tread_depth_mm' => 4.50,
            'sidewall_condition' => SidewallCondition::RETAK->value,
        ], 'PSI', $this->standard, $this->sidewallRules);

        $this->assertSame(EligibilityStatus::PERLU_PERHATIAN, $cracked['item_status']);
    }

    public function test_multi_tire_worst_case_aggregation_and_kpa_input(): void
    {
        // 220.63 kPa = 32.00 PSI (LAYAK)
        $resultTidakLayak = $this->service->evaluateInspection([
            ['tire_position' => 'FR', 'pressure_value' => 220.63, 'tread_depth_mm' => 4.00, 'sidewall_condition' => 'normal'],
            ['tire_position' => 'FL', 'pressure_value' => 220.63, 'tread_depth_mm' => 4.00, 'sidewall_condition' => 'normal'],
            ['tire_position' => 'RL', 'pressure_value' => 220.63, 'tread_depth_mm' => 4.00, 'sidewall_condition' => 'normal'],
            ['tire_position' => 'RR', 'pressure_value' => 220.63, 'tread_depth_mm' => 0.90, 'sidewall_condition' => 'sobek'],
        ], 'kPa', $this->standard, $this->sidewallRules);

        $this->assertSame(EligibilityStatus::TIDAK_LAYAK, $resultTidakLayak['overall_status']);
        // Sorted deterministically: FL first, FR second
        $this->assertSame(TirePosition::FL, $resultTidakLayak['items'][0]['tire_position']);
        $this->assertSame(32.00, $resultTidakLayak['items'][0]['pressure_psi']);

        $resultPerhatian = $this->service->evaluateInspection([
            ['tire_position' => 'FL', 'pressure_value' => 32.00, 'tread_depth_mm' => 4.00, 'sidewall_condition' => 'normal'],
            ['tire_position' => 'FR', 'pressure_value' => 32.00, 'tread_depth_mm' => 4.00, 'sidewall_condition' => 'normal'],
            ['tire_position' => 'RL', 'pressure_value' => 32.00, 'tread_depth_mm' => 4.00, 'sidewall_condition' => 'normal'],
            ['tire_position' => 'RR', 'pressure_value' => 32.00, 'tread_depth_mm' => 1.40, 'sidewall_condition' => 'normal'],
            ['tire_position' => 'SPARE', 'pressure_value' => 32.00, 'tread_depth_mm' => 4.00, 'sidewall_condition' => 'normal'],
        ], 'PSI', $this->standard, $this->sidewallRules);

        $this->assertSame(EligibilityStatus::PERLU_PERHATIAN, $resultPerhatian['overall_status']);
    }
}
