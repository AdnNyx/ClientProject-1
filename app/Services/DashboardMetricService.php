<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EligibilityStatus;
use App\Enums\VehicleCategory;
use App\Models\Inspection;
use App\Models\Vehicle;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardMetricService
{
    /**
     * Mengagregasi metrik real-time dashboard PKB dari tabel inspections dan vehicles.
     *
     * @return array<string, mixed>
     */
    public function getMetrics(): array
    {
        $monthStart = now()->startOfMonth();
        $todayStart = now()->startOfDay();

        $monthlyCounts = Inspection::query()
            ->where('inspected_at', '>=', $monthStart)
            ->select('overall_status', DB::raw('COUNT(*) as total'))
            ->groupBy('overall_status')
            ->pluck('total', 'overall_status');

        $layakMonthly = (int) ($monthlyCounts[EligibilityStatus::LAYAK->value] ?? 0);
        $perhatianMonthly = (int) ($monthlyCounts[EligibilityStatus::PERLU_PERHATIAN->value] ?? 0);
        $tidakLayakMonthly = (int) ($monthlyCounts[EligibilityStatus::TIDAK_LAYAK->value] ?? 0);
        $totalMonthly = $layakMonthly + $perhatianMonthly + $tidakLayakMonthly;

        $todayCount = Inspection::query()
            ->where('inspected_at', '>=', $todayStart)
            ->count();

        $recentInspections = Inspection::query()
            ->with(['vehicle', 'inspector'])
            ->where('inspected_at', '>=', $todayStart)
            ->latest('inspected_at')
            ->limit(10)
            ->get();

        $categoryStats = $this->getCategoryBreakdown($monthStart);

        return [
            'totalMonthly' => $totalMonthly,
            'layakMonthly' => $layakMonthly,
            'perhatianMonthly' => $perhatianMonthly,
            'tidakLayakMonthly' => $tidakLayakMonthly,
            'layakPercentage' => $totalMonthly > 0 ? round(($layakMonthly / $totalMonthly) * 100, 1) : 0.0,
            'todayCount' => $todayCount,
            'vehicleCount' => Vehicle::query()->count(),
            'recentInspections' => $recentInspections,
            'categoryStats' => $categoryStats,
        ];
    }

    /**
     * @return Collection<int, array{category: VehicleCategory, total: int, layak: int, layak_ratio: float}>
     */
    private function getCategoryBreakdown(\DateTimeInterface $since): Collection
    {
        $rows = Inspection::query()
            ->join('vehicles', 'inspections.vehicle_id', '=', 'vehicles.id')
            ->where('inspections.inspected_at', '>=', $since)
            ->select(
                'vehicles.vehicle_category',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN inspections.overall_status = 'LAYAK' THEN 1 ELSE 0 END) as layak_count")
            )
            ->groupBy('vehicles.vehicle_category')
            ->get()
            ->keyBy('vehicle_category');

        return collect(VehicleCategory::cases())->map(function (VehicleCategory $category) use ($rows): array {
            $row = $rows->get($category->value);
            $total = (int) ($row->total ?? 0);
            $layak = (int) ($row->layak_count ?? 0);

            return [
                'category' => $category,
                'total' => $total,
                'layak' => $layak,
                'layak_ratio' => $total > 0 ? round(($layak / $total) * 100, 1) : 0.0,
            ];
        });
    }
}
