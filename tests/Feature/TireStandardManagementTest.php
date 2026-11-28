<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EligibilityStatus;
use App\Enums\SidewallCondition;
use App\Enums\VehicleCategory;
use App\Models\AuditLog;
use App\Models\SidewallRule;
use App\Models\TireStandard;
use App\Models\User;
use Database\Seeders\SidewallRuleSeeder;
use Database\Seeders\TireStandardSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TireStandardManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_tire_standards_and_sidewall_rules_with_audit_log(): void
    {
        $admin = User::factory()->admin()->create();
        $this->seed([TireStandardSeeder::class, SidewallRuleSeeder::class]);

        $payload = [
            'vehicle_category' => VehicleCategory::BUS->value,
            'min_tread_depth_mm' => '1.20',
            'warning_tread_depth_mm' => '2.20',
            'min_pressure_psi' => '100.00',
            'max_pressure_psi' => '120.00',
            'pressure_tolerance_percent' => '8.00',
            'sidewall_rules' => [
                SidewallCondition::NORMAL->value => EligibilityStatus::LAYAK->value,
                SidewallCondition::RETAK->value => EligibilityStatus::PERLU_PERHATIAN->value,
                SidewallCondition::AUS_TIDAK_MERATA->value => EligibilityStatus::TIDAK_LAYAK->value,
                SidewallCondition::BENJOL->value => EligibilityStatus::TIDAK_LAYAK->value,
                SidewallCondition::SOBEK->value => EligibilityStatus::TIDAK_LAYAK->value,
            ],
        ];

        $response = $this->actingAs($admin)->put('/tire-standards', $payload);
        $response->assertRedirect('/tire-standards?category=bus');
        $response->assertSessionHas('success');

        $updatedStandard = TireStandard::query()
            ->where('vehicle_category', VehicleCategory::BUS)
            ->where('is_active', true)
            ->firstOrFail();

        $this->assertSame('1.20', (string) $updatedStandard->min_tread_depth_mm);
        $this->assertSame('100.00', (string) $updatedStandard->min_pressure_psi);
        $this->assertSame($admin->id, $updatedStandard->updated_by);

        $unevenRule = SidewallRule::query()
            ->where('condition_code', SidewallCondition::AUS_TIDAK_MERATA)
            ->firstOrFail();
        $this->assertSame(EligibilityStatus::TIDAK_LAYAK, $unevenRule->resulting_status);

        $log = AuditLog::query()->where('action', 'UPDATE_STANDARD')->first();
        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('95.00', (string) $log->old_values['standard']['min_pressure_psi']);
        $this->assertSame('100.00', (string) $log->new_values['standard']['min_pressure_psi']);
    }

    public function test_invalid_threshold_order_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $this->seed([TireStandardSeeder::class, SidewallRuleSeeder::class]);

        $response = $this->actingAs($admin)->from('/tire-standards')->put('/tire-standards', [
            'vehicle_category' => VehicleCategory::MOBIL_PENUMPANG->value,
            'min_tread_depth_mm' => '2.00',
            'warning_tread_depth_mm' => '1.50',
            'min_pressure_psi' => '40.00',
            'max_pressure_psi' => '35.00',
            'pressure_tolerance_percent' => '10.00',
            'sidewall_rules' => [
                'normal' => 'LAYAK',
                'retak' => 'PERLU_PERHATIAN',
                'aus_tidak_merata' => 'PERLU_PERHATIAN',
                'benjol' => 'TIDAK_LAYAK',
                'sobek' => 'TIDAK_LAYAK',
            ],
        ]);

        $response->assertSessionHasErrors(['warning_tread_depth_mm', 'max_pressure_psi']);
    }
}
