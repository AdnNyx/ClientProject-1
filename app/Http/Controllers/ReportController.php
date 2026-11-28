<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Inspection;
use App\Services\ReportPdfService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportPdfService $reportPdfService
    ) {}

    public function show(Inspection $inspection): View
    {
        Gate::authorize('view', $inspection);

        return view('reports.show', $this->reportPdfService->prepareReportData($inspection));
    }

    public function pdf(Inspection $inspection): Response
    {
        Gate::authorize('view', $inspection);

        return $this->reportPdfService->downloadPdf($inspection);
    }
}
