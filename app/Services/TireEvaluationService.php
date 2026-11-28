<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EligibilityStatus;
use App\Enums\SidewallCondition;
use App\Enums\TirePosition;
use App\Models\SidewallRule;
use App\Models\TireStandard;
use App\Support\UnitConverter;

class TireEvaluationService
{
    /**
     * Evaluasi kedalaman tapak ban (mm) terhadap standar kategori kendaraan.
     *
     * @return array{status: EligibilityStatus, reason: ?string}
     */
    public function evaluateTreadDepth(float $treadDepthMm, TireStandard $standard): array
    {
        $depth = round($treadDepthMm, 2);
        $minDepth = round((float) $standard->min_tread_depth_mm, 2);
        $warnDepth = round((float) $standard->warning_tread_depth_mm, 2);

        $depthFmt = UnitConverter::formatDecimal($depth);
        $minFmt = UnitConverter::formatDecimal($minDepth);
        $warnFmt = UnitConverter::formatDecimal($warnDepth);

        if ($depth < $minDepth) {
            return [
                'status' => EligibilityStatus::TIDAK_LAYAK,
                'reason' => "Kedalaman tapak ({$depthFmt} mm) di bawah batas minimum ({$minFmt} mm)",
            ];
        }

        if ($depth < $warnDepth) {
            return [
                'status' => EligibilityStatus::PERLU_PERHATIAN,
                'reason' => "Kedalaman tapak ({$depthFmt} mm) mendekati batas keausan ({$warnFmt} mm)",
            ];
        }

        return [
            'status' => EligibilityStatus::LAYAK,
            'reason' => null,
        ];
    }

    /**
     * Evaluasi tekanan angin ban (basis PSI) beserta zona toleransi persen.
     *
     * @return array{status: EligibilityStatus, reason: ?string}
     */
    public function evaluatePressure(float $pressurePsi, TireStandard $standard): array
    {
        $psi = round($pressurePsi, 2);
        $bounds = $this->calculatePressureBounds($standard);

        $psiFmt = UnitConverter::formatDecimal($psi);
        $minFmt = UnitConverter::formatDecimal($bounds['min_pressure_psi']);
        $maxFmt = UnitConverter::formatDecimal($bounds['max_pressure_psi']);
        $lowTolFmt = UnitConverter::formatDecimal($bounds['low_tolerance_psi']);
        $highTolFmt = UnitConverter::formatDecimal($bounds['high_tolerance_psi']);

        if ($psi < $bounds['low_tolerance_psi']) {
            return [
                'status' => EligibilityStatus::TIDAK_LAYAK,
                'reason' => "Tekanan angin ({$psiFmt} PSI) sangat kurang dari batas toleransi ({$lowTolFmt} PSI)",
            ];
        }

        if ($psi > $bounds['high_tolerance_psi']) {
            return [
                'status' => EligibilityStatus::TIDAK_LAYAK,
                'reason' => "Tekanan angin ({$psiFmt} PSI) melebihi batas maksimum toleransi ({$highTolFmt} PSI)",
            ];
        }

        if ($psi < $bounds['min_pressure_psi']) {
            return [
                'status' => EligibilityStatus::PERLU_PERHATIAN,
                'reason' => "Tekanan angin ({$psiFmt} PSI) sedikit di bawah standar ({$minFmt} PSI)",
            ];
        }

        if ($psi > $bounds['max_pressure_psi']) {
            return [
                'status' => EligibilityStatus::PERLU_PERHATIAN,
                'reason' => "Tekanan angin ({$psiFmt} PSI) sedikit di atas standar ({$maxFmt} PSI)",
            ];
        }

        return [
            'status' => EligibilityStatus::LAYAK,
            'reason' => null,
        ];
    }

    /**
     * Evaluasi kondisi dinding samping ban berdasarkan peta sidewall_rules.
     *
     * @param  array<string, array{label: string, resulting_status: EligibilityStatus|string}>  $sidewallRulesMap
     * @return array{status: EligibilityStatus, reason: ?string}
     */
    public function evaluateSidewall(SidewallCondition $condition, array $sidewallRulesMap): array
    {
        $ruleEntry = $sidewallRulesMap[$condition->value] ?? null;

        if ($ruleEntry !== null) {
            $status = $ruleEntry['resulting_status'] instanceof EligibilityStatus
                ? $ruleEntry['resulting_status']
                : EligibilityStatus::from((string) $ruleEntry['resulting_status']);
            $label = (string) ($ruleEntry['label'] ?? $condition->label());
        } else {
            $status = $condition->defaultResultingStatus();
            $label = $condition->label();
        }

        if ($status === EligibilityStatus::LAYAK) {
            return [
                'status' => EligibilityStatus::LAYAK,
                'reason' => null,
            ];
        }

        return [
            'status' => $status,
            'reason' => "Kondisi dinding ban: {$label}",
        ];
    }

    /**
     * Evaluasi lengkap 1 item ban (konversi satuan + 3 sub-parameter + agregasi worst-case).
     *
     * @param  array{tire_position: string, pressure_value: float|int|string, tread_depth_mm: float|int|string, sidewall_condition: string, notes?: ?string}  $tireInput
     * @param  array<string, array{label: string, resulting_status: EligibilityStatus|string}>  $sidewallRulesMap
     * @return array{
     *   tire_position: TirePosition,
     *   pressure_psi: float,
     *   pressure_kpa: float,
     *   tread_depth_mm: float,
     *   sidewall_condition: SidewallCondition,
     *   item_status: EligibilityStatus,
     *   evaluation_notes: ?string
     * }
     */
    public function evaluateItem(
        array $tireInput,
        string $pressureUnit,
        TireStandard $standard,
        array $sidewallRulesMap
    ): array {
        $position = TirePosition::from((string) $tireInput['tire_position']);
        $sidewall = SidewallCondition::from((string) $tireInput['sidewall_condition']);
        $treadDepthMm = round((float) $tireInput['tread_depth_mm'], 2);
        $pressure = UnitConverter::normalizePressure($tireInput['pressure_value'], $pressureUnit);

        $treadResult = $this->evaluateTreadDepth($treadDepthMm, $standard);
        $pressureResult = $this->evaluatePressure($pressure['pressure_psi'], $standard);
        $sidewallResult = $this->evaluateSidewall($sidewall, $sidewallRulesMap);

        $itemStatus = EligibilityStatus::worstOf(
            $treadResult['status'],
            $pressureResult['status'],
            $sidewallResult['status']
        );

        $reasons = array_values(array_filter([
            $treadResult['reason'],
            $pressureResult['reason'],
            $sidewallResult['reason'],
        ]));

        $manualNote = isset($tireInput['notes']) ? trim((string) $tireInput['notes']) : '';
        if ($manualNote !== '') {
            $reasons[] = "Catatan: {$manualNote}";
        }

        $combinedNotes = $reasons !== [] ? mb_substr(implode('; ', $reasons), 0, 255) : null;

        return [
            'tire_position' => $position,
            'pressure_psi' => $pressure['pressure_psi'],
            'pressure_kpa' => $pressure['pressure_kpa'],
            'tread_depth_mm' => $treadDepthMm,
            'sidewall_condition' => $sidewall,
            'item_status' => $itemStatus,
            'evaluation_notes' => $combinedNotes,
        ];
    }

    /**
     * Evaluasi seluruh item ban pada 1 sesi pengujian dan bangun snapshot standar historis.
     *
     * @param  list<array{tire_position: string, pressure_value: float|int|string, tread_depth_mm: float|int|string, sidewall_condition: string, notes?: ?string}>  $tiresInput
     * @param  array<string, array{label: string, resulting_status: EligibilityStatus|string}>  $sidewallRulesMap
     * @return array{
     *   overall_status: EligibilityStatus,
     *   items: list<array{tire_position: TirePosition, pressure_psi: float, pressure_kpa: float, tread_depth_mm: float, sidewall_condition: SidewallCondition, item_status: EligibilityStatus, evaluation_notes: ?string}>,
     *   standard_snapshot_json: array<string, mixed>
     * }
     */
    public function evaluateInspection(
        array $tiresInput,
        string $pressureUnit,
        TireStandard $standard,
        array $sidewallRulesMap
    ): array {
        $evaluatedItems = [];
        $statuses = [];

        foreach ($tiresInput as $tireInput) {
            $evaluated = $this->evaluateItem($tireInput, $pressureUnit, $standard, $sidewallRulesMap);
            $evaluatedItems[] = $evaluated;
            $statuses[] = $evaluated['item_status'];
        }

        usort(
            $evaluatedItems,
            fn (array $a, array $b): int => $a['tire_position']->sortOrder() <=> $b['tire_position']->sortOrder()
        );

        $overallStatus = EligibilityStatus::worstOf(...$statuses);

        return [
            'overall_status' => $overallStatus,
            'items' => $evaluatedItems,
            'standard_snapshot_json' => $this->buildStandardSnapshot($standard, $sidewallRulesMap),
        ];
    }

    /**
     * @return array{
     *   min_pressure_psi: float,
     *   max_pressure_psi: float,
     *   tolerance_percent: float,
     *   low_tolerance_psi: float,
     *   high_tolerance_psi: float
     * }
     */
    public function calculatePressureBounds(TireStandard $standard): array
    {
        $minPsi = round((float) $standard->min_pressure_psi, 2);
        $maxPsi = round((float) $standard->max_pressure_psi, 2);
        $tolPct = round((float) $standard->pressure_tolerance_percent, 2);
        $tolFraction = $tolPct / 100;

        return [
            'min_pressure_psi' => $minPsi,
            'max_pressure_psi' => $maxPsi,
            'tolerance_percent' => $tolPct,
            'low_tolerance_psi' => round($minPsi * (1 - $tolFraction), 2),
            'high_tolerance_psi' => round($maxPsi * (1 + $tolFraction), 2),
        ];
    }

    /**
     * @return array<string, array{label: string, resulting_status: EligibilityStatus}>
     */
    public function loadSidewallRulesMap(): array
    {
        return SidewallRule::query()
            ->get()
            ->mapWithKeys(fn (SidewallRule $rule): array => [
                $rule->condition_code->value => [
                    'label' => $rule->label,
                    'resulting_status' => $rule->resulting_status,
                ],
            ])
            ->all();
    }

    /**
     * @param  array<string, array{label: string, resulting_status: EligibilityStatus|string}>  $sidewallRulesMap
     * @return array<string, mixed>
     */
    public function buildStandardSnapshot(TireStandard $standard, array $sidewallRulesMap): array
    {
        $bounds = $this->calculatePressureBounds($standard);

        $normalizedSidewall = [];
        foreach ($sidewallRulesMap as $code => $rule) {
            $status = $rule['resulting_status'] instanceof EligibilityStatus
                ? $rule['resulting_status']->value
                : (string) $rule['resulting_status'];

            $normalizedSidewall[$code] = [
                'label' => (string) $rule['label'],
                'resulting_status' => $status,
            ];
        }

        return [
            'standard_id' => $standard->id,
            'vehicle_category' => $standard->vehicle_category->value,
            'min_tread_depth_mm' => UnitConverter::formatDecimal($standard->min_tread_depth_mm),
            'warning_tread_depth_mm' => UnitConverter::formatDecimal($standard->warning_tread_depth_mm),
            'min_pressure_psi' => UnitConverter::formatDecimal($bounds['min_pressure_psi']),
            'max_pressure_psi' => UnitConverter::formatDecimal($bounds['max_pressure_psi']),
            'pressure_tolerance_percent' => UnitConverter::formatDecimal($bounds['tolerance_percent']),
            'low_tolerance_psi' => UnitConverter::formatDecimal($bounds['low_tolerance_psi']),
            'high_tolerance_psi' => UnitConverter::formatDecimal($bounds['high_tolerance_psi']),
            'sidewall_rules' => $normalizedSidewall,
            'captured_at' => now()->toIso8601String(),
        ];
    }
}
