<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\DuplicateInspectionException;
use App\Exceptions\MissingTireStandardException;
use App\Models\Inspection;
use App\Models\TireStandard;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\UnitConverter;
use Illuminate\Support\Facades\DB;

class InspectionService
{
    public function __construct(
        private readonly TireEvaluationService $evaluationService
    ) {}

    /**
     * Orkestrasi transaksi atomik pembuatan sesi pengujian ban beserta snapshot standar historis.
     *
     * @param  array{pressure_unit: string, summary_notes?: ?string, tires: list<array{tire_position: string, pressure_value: float|int|string, tread_depth_mm: float|int|string, sidewall_condition: string, notes?: ?string}>}  $payload
     */
    public function createInspection(Vehicle $vehicle, User $inspector, array $payload): Inspection
    {
        $standard = TireStandard::query()
            ->where('vehicle_category', $vehicle->vehicle_category->value)
            ->where('is_active', true)
            ->first();

        if ($standard === null) {
            throw new MissingTireStandardException($vehicle->vehicle_category);
        }

        $sidewallRulesMap = $this->evaluationService->loadSidewallRulesMap();
        $evaluation = $this->evaluationService->evaluateInspection(
            $payload['tires'],
            $payload['pressure_unit'],
            $standard,
            $sidewallRulesMap
        );

        return DB::transaction(function () use ($vehicle, $inspector, $payload, $evaluation): Inspection {
            $this->guardAgainstRecentDuplicate($vehicle, $payload['summary_notes'] ?? null, $evaluation['items']);

            $now = now();
            $inspectionCode = $this->generateInspectionCode($now->format('Ymd'));

            $inspection = Inspection::query()->create([
                'inspection_code' => $inspectionCode,
                'vehicle_id' => $vehicle->id,
                'inspector_id' => $inspector->id,
                'inspected_at' => $now,
                'overall_status' => $evaluation['overall_status'],
                'summary_notes' => isset($payload['summary_notes']) && trim((string) $payload['summary_notes']) !== ''
                    ? trim((string) $payload['summary_notes'])
                    : null,
                'standard_snapshot_json' => $evaluation['standard_snapshot_json'],
            ]);

            foreach ($evaluation['items'] as $item) {
                $inspection->tireItems()->create([
                    'tire_position' => $item['tire_position'],
                    'pressure_psi' => $item['pressure_psi'],
                    'pressure_kpa' => $item['pressure_kpa'],
                    'tread_depth_mm' => $item['tread_depth_mm'],
                    'sidewall_condition' => $item['sidewall_condition'],
                    'item_status' => $item['item_status'],
                    'evaluation_notes' => $item['evaluation_notes'],
                ]);
            }

            return $inspection->load(['vehicle', 'inspector', 'tireItems']);
        });
    }

    /**
     * Mencegah double-submit pengujian identik untuk kendaraan yang sama dalam 30 detik terakhir.
     *
     * @param  list<array<string, mixed>>  $newItems
     */
    private function guardAgainstRecentDuplicate(Vehicle $vehicle, ?string $summaryNotes, array $newItems): void
    {
        $recentInspection = Inspection::query()
            ->with('tireItems')
            ->where('vehicle_id', $vehicle->id)
            ->where('inspected_at', '>=', now()->subSeconds(30))
            ->latest('id')
            ->first();

        if ($recentInspection === null) {
            return;
        }

        $normalizedNewSummary = trim((string) $summaryNotes);
        $normalizedOldSummary = trim((string) $recentInspection->summary_notes);

        if ($normalizedNewSummary !== $normalizedOldSummary) {
            return;
        }

        $existingSignature = $recentInspection->tireItems
            ->map(fn ($item): array => [
                'pos' => $item->tire_position->value,
                'psi' => UnitConverter::formatDecimal($item->pressure_psi),
                'tread' => UnitConverter::formatDecimal($item->tread_depth_mm),
                'sidewall' => $item->sidewall_condition->value,
            ])
            ->sortBy('pos')
            ->values()
            ->all();

        $incomingSignature = collect($newItems)
            ->map(fn (array $item): array => [
                'pos' => $item['tire_position']->value,
                'psi' => UnitConverter::formatDecimal($item['pressure_psi']),
                'tread' => UnitConverter::formatDecimal($item['tread_depth_mm']),
                'sidewall' => $item['sidewall_condition']->value,
            ])
            ->sortBy('pos')
            ->values()
            ->all();

        if ($existingSignature === $incomingSignature) {
            throw new DuplicateInspectionException();
        }
    }

    private function generateInspectionCode(string $dateSegment): string
    {
        $prefix = "PKB-{$dateSegment}-";

        $latestCode = Inspection::query()
            ->where('inspection_code', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('inspection_code')
            ->value('inspection_code');

        $nextSequence = 1;
        if (is_string($latestCode) && preg_match('/(\d{4})$/', $latestCode, $matches) === 1) {
            $nextSequence = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
    }
}
