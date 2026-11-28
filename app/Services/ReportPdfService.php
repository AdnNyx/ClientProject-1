<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Inspection;
use App\Models\InspectionTireItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class ReportPdfService
{
    /**
     * Menyiapkan data laporan terstruktur dan null-safe dari rekaman inspeksi + snapshot historis.
     *
     * @return array{
     *   inspection: Inspection,
     *   sortedItems: \Illuminate\Support\Collection<int, InspectionTireItem>,
     *   snapshot: array<string, mixed>
     * }
     */
    public function prepareReportData(Inspection $inspection): array
    {
        $inspection->loadMissing(['vehicle', 'inspector', 'tireItems']);

        $sortedItems = $inspection->tireItems
            ->sortBy(fn (InspectionTireItem $item): int => $item->tire_position->sortOrder())
            ->values();

        return [
            'inspection' => $inspection,
            'sortedItems' => $sortedItems,
            'snapshot' => $inspection->standard_snapshot_json ?? [],
        ];
    }

    public function downloadPdf(Inspection $inspection): Response
    {
        $data = $this->prepareReportData($inspection);
        $filename = "PKB-Report-{$inspection->inspection_code}.pdf";

        return Pdf::loadView('reports.pdf', $data)
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }
}
