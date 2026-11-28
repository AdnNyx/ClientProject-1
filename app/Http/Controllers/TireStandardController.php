<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EligibilityStatus;
use App\Enums\SidewallCondition;
use App\Enums\VehicleCategory;
use App\Http\Requests\UpdateTireStandardRequest;
use App\Models\AuditLog;
use App\Models\SidewallRule;
use App\Models\TireStandard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TireStandardController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', TireStandard::class);

        $selectedCategory = (string) $request->query('category', VehicleCategory::MOBIL_PENUMPANG->value);
        if (! in_array($selectedCategory, VehicleCategory::values(), true)) {
            $selectedCategory = VehicleCategory::MOBIL_PENUMPANG->value;
        }

        $standards = TireStandard::query()
            ->active()
            ->with('updatedBy')
            ->get()
            ->keyBy(fn (TireStandard $s): string => $s->vehicle_category->value);

        $activeStandard = $standards->get($selectedCategory);
        $sidewallRules = SidewallRule::query()->orderBy('id')->get();
        $recentLogs = AuditLog::query()
            ->with('user')
            ->where('action', 'UPDATE_STANDARD')
            ->latest('created_at')
            ->limit(8)
            ->get();

        return view('tire-standards.index', [
            'categories' => VehicleCategory::cases(),
            'selectedCategory' => $selectedCategory,
            'standards' => $standards,
            'activeStandard' => $activeStandard,
            'sidewallRules' => $sidewallRules,
            'eligibilityStatuses' => EligibilityStatus::cases(),
            'recentLogs' => $recentLogs,
        ]);
    }

    public function update(UpdateTireStandardRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $category = VehicleCategory::from($data['vehicle_category']);

        DB::transaction(function () use ($data, $category, $request): void {
            $standard = TireStandard::query()
                ->where('vehicle_category', $category->value)
                ->where('is_active', true)
                ->first();

            $oldStandardValues = $standard?->only([
                'min_tread_depth_mm',
                'warning_tread_depth_mm',
                'min_pressure_psi',
                'max_pressure_psi',
                'pressure_tolerance_percent',
            ]);

            $oldSidewallRules = SidewallRule::query()
                ->get()
                ->mapWithKeys(fn (SidewallRule $r): array => [$r->condition_code->value => $r->resulting_status->value])
                ->all();

            if ($standard === null) {
                $standard = TireStandard::query()->create([
                    'vehicle_category' => $category,
                    'min_tread_depth_mm' => $data['min_tread_depth_mm'],
                    'warning_tread_depth_mm' => $data['warning_tread_depth_mm'],
                    'min_pressure_psi' => $data['min_pressure_psi'],
                    'max_pressure_psi' => $data['max_pressure_psi'],
                    'pressure_tolerance_percent' => $data['pressure_tolerance_percent'],
                    'is_active' => true,
                    'updated_by' => $request->user()->id,
                ]);
            } else {
                $standard->update([
                    'min_tread_depth_mm' => $data['min_tread_depth_mm'],
                    'warning_tread_depth_mm' => $data['warning_tread_depth_mm'],
                    'min_pressure_psi' => $data['min_pressure_psi'],
                    'max_pressure_psi' => $data['max_pressure_psi'],
                    'pressure_tolerance_percent' => $data['pressure_tolerance_percent'],
                    'updated_by' => $request->user()->id,
                ]);
            }

            foreach ($data['sidewall_rules'] as $conditionCode => $resultingStatus) {
                if (in_array($conditionCode, SidewallCondition::values(), true)) {
                    SidewallRule::query()
                        ->where('condition_code', $conditionCode)
                        ->update(['resulting_status' => $resultingStatus]);
                }
            }

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'UPDATE_STANDARD',
                'target_type' => TireStandard::class,
                'target_id' => $standard->id,
                'old_values' => [
                    'vehicle_category' => $category->value,
                    'standard' => $oldStandardValues,
                    'sidewall_rules' => $oldSidewallRules,
                ],
                'new_values' => [
                    'vehicle_category' => $category->value,
                    'standard' => $standard->only([
                        'min_tread_depth_mm',
                        'warning_tread_depth_mm',
                        'min_pressure_psi',
                        'max_pressure_psi',
                        'pressure_tolerance_percent',
                    ]),
                    'sidewall_rules' => $data['sidewall_rules'],
                ],
                'created_at' => now(),
            ]);
        });

        return redirect()
            ->route('tire-standards.index', ['category' => $category->value])
            ->with('success', "Standar kelayakan ban kategori {$category->label()} berhasil diperbarui dan dicatat pada log audit.");
    }
}
