<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\DashboardMetricService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardMetricService $metricService
    ) {}

    public function __invoke(): View
    {
        return view('dashboard.index', $this->metricService->getMetrics());
    }
}
