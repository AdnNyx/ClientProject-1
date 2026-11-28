<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EligibilityStatus;
use App\Enums\SidewallCondition;
use App\Enums\TirePosition;
use App\Exceptions\DuplicateInspectionException;
use App\Exceptions\MissingTireStandardException;
use App\Http\Requests\StoreInspectionRequest;
use App\Models\Inspection;
use App\Models\InspectionTireItem;
use App\Models\SidewallRule;
use App\Models\TireStandard;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\InspectionService;
use App\Services\TireEvaluationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InspectionController extends Controller
{
    public function __construct(
        private readonly InspectionService $inspectionService,
        private readonly TireEvaluationService $evaluationService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Inspection::class);

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');
        $inspectorId = (string) $request->query('inspector_id', '');

        $inspections = Inspection::query()
            ->with(['vehicle', 'inspector', 'tireItems'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('inspection_code', 'like', "%{$search}%")
                        ->orWhereHas('vehicle', function ($vq) use ($search): void {
                            $vq->withTrashed()
                                ->where('test_number', 'like', "%{$search}%")
                                ->orWhere('plate_number', 'like', "%{$search}%");
                        });
                });
            })
            ->when(in_array($status, EligibilityStatus::values(), true), fn ($q) => $q->where('overall_status', $status))
            ->when($dateFrom !== '', fn ($q) => $q->where('inspected_at', '>=', Carbon::parse($dateFrom)->startOfDay()))
            ->when($dateTo !== '', fn ($q) => $q->where('inspected_at', '<=', Carbon::parse($dateTo)->endOfDay()))
            ->when($inspectorId !== '' && ctype_digit($inspectorId), fn ($q) => $q->where('inspector_id', (int) $inspectorId))
            ->latest('inspected_at')
            ->paginate(15)
            ->withQueryString();

        $inspectors = User::withTrashed()
            ->orderBy('name')
            ->get(['id', 'name', 'nip_nrp']);

        return view('inspections.index', [
            'inspections' => $inspections,
            'search' => $search,
            'status' => $status,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'inspectorId' => $inspectorId,
            'statuses' => EligibilityStatus::cases(),
            'inspectors' => $inspectors,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Inspection::class);

        $vehicles = Vehicle::query()
            ->orderBy('plate_number')
            ->get();

        $vehiclesPayload = $vehicles->map(function (Vehicle $vehicle): array {
            $positions = array_map(
                fn (TirePosition $pos): array => [
                    'code' => $pos->value,
                    'label' => $pos->label(),
                ],
                TirePosition::positionsForTireCount($vehicle->tire_count)
            );

            return [
                'id' => $vehicle->id,
                'test_number' => $vehicle->test_number,
                'plate_number' => $vehicle->plate_number,
                'chassis_number' => $vehicle->chassis_number,
                'vehicle_category' => $vehicle->vehicle_category->value,
                'vehicle_category_label' => $vehicle->vehicle_category->label(),
                'brand' => $vehicle->brand,
                'model' => $vehicle->model,
                'manufacture_year' => $vehicle->manufacture_year,
                'axle_count' => $vehicle->axle_count,
                'tire_count' => $vehicle->tire_count,
                'positions' => $positions,
            ];
        })->values();

        $standardsPayload = TireStandard::query()
            ->active()
            ->get()
            ->mapWithKeys(function (TireStandard $standard): array {
                $bounds = $this->evaluationService->calculatePressureBounds($standard);

                return [
                    $standard->vehicle_category->value => [
                        'min_tread_depth_mm' => (float) $standard->min_tread_depth_mm,
                        'warning_tread_depth_mm' => (float) $standard->warning_tread_depth_mm,
                        'min_pressure_psi' => $bounds['min_pressure_psi'],
                        'max_pressure_psi' => $bounds['max_pressure_psi'],
                        'pressure_tolerance_percent' => $bounds['tolerance_percent'],
                        'low_tolerance_psi' => $bounds['low_tolerance_psi'],
                        'high_tolerance_psi' => $bounds['high_tolerance_psi'],
                    ],
                ];
            })
            ->all();

        $sidewallRulesPayload = SidewallRule::query()
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (SidewallRule $rule): array => [
                $rule->condition_code->value => [
                    'label' => $rule->label,
                    'resulting_status' => $rule->resulting_status->value,
                ],
            ])
            ->all();

        return view('inspections.create', [
            'vehicles' => $vehicles,
            'vehiclesPayload' => $vehiclesPayload,
            'standardsPayload' => $standardsPayload,
            'sidewallRulesPayload' => $sidewallRulesPayload,
            'sidewallConditions' => SidewallCondition::cases(),
            'tirePositions' => TirePosition::cases(),
            'preselectedVehicleId' => (int) ($request->old('vehicle_id') ?: $request->query('vehicle_id', 0)),
        ]);
    }

    public function store(StoreInspectionRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $vehicle = Vehicle::query()->findOrFail($validated['vehicle_id']);

        try {
            $inspection = $this->inspectionService->createInspection(
                $vehicle,
                $request->user(),
                $validated
            );
        } catch (MissingTireStandardException|DuplicateInspectionException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('inspections.report', $inspection)
            ->with('success', "Pengujian kondisi ban {$inspection->inspection_code} berhasil divalidasi dan disimpan.");
    }

    public function show(Inspection $inspection): View
    {
        Gate::authorize('view', $inspection);

        $inspection->load(['vehicle', 'inspector', 'tireItems']);
        $sortedItems = $inspection->tireItems
            ->sortBy(fn (InspectionTireItem $item): int => $item->tire_position->sortOrder())
            ->values();

        return view('inspections.show', [
            'inspection' => $inspection,
            'sortedItems' => $sortedItems,
            'snapshot' => $inspection->standard_snapshot_json ?? [],
        ]);
    }
}
