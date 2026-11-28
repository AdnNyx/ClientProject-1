@extends('layouts.app')

@section('title', 'Standar Kelayakan Ban')
@section('surface', 'dark')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold text-white tracking-tight">Standar Kelayakan Ban PKB</h1>
            <p class="mt-1 text-sm text-ink-muted-strong">
                Atur ambang batas kedalaman tapak, tekanan angin ideal, toleransi deviasi, serta pemetaan kondisi dinding samping ban.
            </p>
        </div>

        {{-- 4 Category Tabs --}}
        <div class="flex flex-wrap gap-2 border-b border-hairline-dark pb-3">
            @foreach($categories as $category)
                @php
                    $isActiveTab = $selectedCategory === $category->value;
                @endphp
                <a href="{{ route('tire-standards.index', ['category' => $category->value]) }}"
                   class="px-4 py-2 rounded-md text-sm font-medium transition-colors border {{ $isActiveTab ? 'bg-brand text-ink border-brand font-semibold' : 'bg-surface-card-dark text-ink-muted-strong border-hairline-dark hover:text-white hover:border-ink-muted' }}">
                    {{ $category->label() }}
                </a>
            @endforeach
        </div>

        @if($errors->any())
            <x-alert type="error" surface="dark" :dismissible="false">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form method="POST"
              action="{{ route('tire-standards.update') }}"
              x-data="{
                  minPsi: {{ (float) old('min_pressure_psi', $activeStandard?->min_pressure_psi ?? 30) }},
                  maxPsi: {{ (float) old('max_pressure_psi', $activeStandard?->max_pressure_psi ?? 36) }},
                  tolPct: {{ (float) old('pressure_tolerance_percent', $activeStandard?->pressure_tolerance_percent ?? 10) }},
                  get lowTol() {
                      return (Math.round(this.minPsi * (1 - (this.tolPct / 100)) * 100) / 100).toFixed(2);
                  },
                  get highTol() {
                      return (Math.round(this.maxPsi * (1 + (this.tolPct / 100)) * 100) / 100).toFixed(2);
                  }
              }"
              class="space-y-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="vehicle_category" value="{{ $selectedCategory }}">

            {{-- Threshold Card --}}
            <div class="bg-surface-card-dark border border-hairline-dark rounded-xl p-6 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-hairline-dark pb-4">
                    <div>
                        <h2 class="text-base font-semibold text-white">
                            Ambang Batas Teknis — {{ \App\Enums\VehicleCategory::from($selectedCategory)->label() }}
                        </h2>
                        @if($activeStandard?->updatedBy)
                            <p class="mt-0.5 text-xs text-ink-muted">
                                Diperbarui terakhir oleh {{ $activeStandard->updatedBy->name }} pada <span class="font-mono-num">{{ $activeStandard->updated_at?->format('d M Y H:i') }} WIB</span>
                            </p>
                        @endif
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-sm text-xs font-mono-num bg-status-layak/15 text-status-layak border border-status-layak/30">
                        STANDAR AKTIF
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div>
                        <label for="min_tread_depth_mm" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">
                            Tapak Min. Mutlak (mm)
                        </label>
                        <input id="min_tread_depth_mm" name="min_tread_depth_mm" type="number" step="0.01" min="0.50" max="10.00"
                               value="{{ old('min_tread_depth_mm', $activeStandard?->min_tread_depth_mm ?? '1.00') }}" required
                               class="w-full h-10 px-3 rounded-md bg-canvas-dark border border-hairline-dark text-sm font-mono-num text-white focus:outline-none focus:ring-2 focus:ring-status-info">
                    </div>

                    <div>
                        <label for="warning_tread_depth_mm" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">
                            Ambang Peringatan (mm)
                        </label>
                        <input id="warning_tread_depth_mm" name="warning_tread_depth_mm" type="number" step="0.01" min="0.50" max="15.00"
                               value="{{ old('warning_tread_depth_mm', $activeStandard?->warning_tread_depth_mm ?? '1.60') }}" required
                               class="w-full h-10 px-3 rounded-md bg-canvas-dark border border-hairline-dark text-sm font-mono-num text-white focus:outline-none focus:ring-2 focus:ring-status-info">
                    </div>

                    <div>
                        <label for="min_pressure_psi" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">
                            Tekanan Min. Ideal (PSI)
                        </label>
                        <input id="min_pressure_psi" name="min_pressure_psi" type="number" step="0.01" min="15.00" max="150.00"
                               x-model.number="minPsi" required
                               class="w-full h-10 px-3 rounded-md bg-canvas-dark border border-hairline-dark text-sm font-mono-num text-white focus:outline-none focus:ring-2 focus:ring-status-info">
                    </div>

                    <div>
                        <label for="max_pressure_psi" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">
                            Tekanan Maks. Ideal (PSI)
                        </label>
                        <input id="max_pressure_psi" name="max_pressure_psi" type="number" step="0.01" min="15.00" max="180.00"
                               x-model.number="maxPsi" required
                               class="w-full h-10 px-3 rounded-md bg-canvas-dark border border-hairline-dark text-sm font-mono-num text-white focus:outline-none focus:ring-2 focus:ring-status-info">
                    </div>

                    <div>
                        <label for="pressure_tolerance_percent" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">
                            Toleransi Deviasi (%)
                        </label>
                        <input id="pressure_tolerance_percent" name="pressure_tolerance_percent" type="number" step="0.01" min="0.00" max="30.00"
                               x-model.number="tolPct" required
                               class="w-full h-10 px-3 rounded-md bg-canvas-dark border border-hairline-dark text-sm font-mono-num text-white focus:outline-none focus:ring-2 focus:ring-status-info">
                    </div>
                </div>

                {{-- Live Tolerance Zone Preview --}}
                <div class="bg-canvas-dark border border-hairline-dark rounded-lg p-4 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                    <div>
                        <span class="text-ink-muted block uppercase">Zona Layak (PSI)</span>
                        <span class="mt-1 inline-block font-mono-num text-sm font-semibold text-status-layak" x-text="Number(minPsi).toFixed(2) + ' – ' + Number(maxPsi).toFixed(2) + ' PSI'"></span>
                    </div>
                    <div>
                        <span class="text-ink-muted block uppercase">Zona Toleransi Peringatan (PSI)</span>
                        <span class="mt-1 inline-block font-mono-num text-sm font-semibold text-brand" x-text="lowTol + ' – ' + highTol + ' PSI'"></span>
                    </div>
                    <div>
                        <span class="text-ink-muted block uppercase">Batas Tidak Layak (PSI)</span>
                        <span class="mt-1 inline-block font-mono-num text-sm font-semibold text-status-tidak" x-text="'< ' + lowTol + ' atau > ' + highTol + ' PSI'"></span>
                    </div>
                </div>
            </div>

            {{-- Sidewall Rules Table --}}
            <div class="bg-surface-card-dark border border-hairline-dark rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-hairline-dark">
                    <h2 class="text-base font-semibold text-white">Pemetaan Aturan Kondisi Dinding Samping Ban (Sidewall Rules)</h2>
                    <p class="mt-0.5 text-xs text-ink-muted-strong">Aturan ini berlaku global pada evaluasi kondisi fisik dinding samping ban.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-hairline-dark text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                                <th class="px-6 py-3">Kode Kondisi</th>
                                <th class="px-6 py-3">Label & Kriteria Fisik</th>
                                <th class="px-6 py-3">Status Hasil Evaluasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline-dark text-sm">
                            @foreach($sidewallRules as $rule)
                                @php
                                    $code = $rule->condition_code->value;
                                    $selectedStatus = old("sidewall_rules.{$code}", $rule->resulting_status->value);
                                @endphp
                                <tr class="hover:bg-surface-elevated-dark/50">
                                    <td class="px-6 py-3.5 font-mono-num text-brand">{{ $code }}</td>
                                    <td class="px-6 py-3.5">
                                        <div class="font-medium text-white">{{ $rule->label }}</div>
                                        @if($rule->description)
                                            <div class="text-xs text-ink-muted">{{ $rule->description }}</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3.5">
                                        <select name="sidewall_rules[{{ $code }}]"
                                                class="w-full sm:w-52 h-9 px-3 rounded-md bg-canvas-dark border border-hairline-dark text-xs font-mono-num font-semibold text-white focus:outline-none focus:ring-2 focus:ring-status-info">
                                            @foreach($eligibilityStatuses as $status)
                                                <option value="{{ $status->value }}" {{ $selectedStatus === $status->value ? 'selected' : '' }}>
                                                    {{ $status->value }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-4 bg-canvas-dark/60 border-t border-hairline-dark flex justify-end">
                    <button type="submit"
                            class="h-10 px-6 rounded-md bg-brand hover:bg-brand-active text-ink text-sm font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-status-info">
                        Perbarui Standar Kelayakan
                    </button>
                </div>
            </div>
        </form>

        {{-- Recent Audit Log --}}
        <div class="bg-surface-card-dark border border-hairline-dark rounded-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-hairline-dark">
                <h2 class="text-sm font-semibold text-white">Riwayat Perubahan Standar Kelayakan (Audit Log)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-hairline-dark text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                            <th class="px-6 py-3">Waktu</th>
                            <th class="px-6 py-3">Supervisor</th>
                            <th class="px-6 py-3">Kategori</th>
                            <th class="px-6 py-3">Nilai Baru</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline-dark text-xs">
                        @forelse($recentLogs as $log)
                            <tr>
                                <td class="px-6 py-3 font-mono-num text-ink-muted-strong">{{ $log->created_at?->format('d M Y H:i') }} WIB</td>
                                <td class="px-6 py-3 text-white">{{ $log->user?->name }}</td>
                                <td class="px-6 py-3 font-mono-num text-brand">{{ $log->new_values['vehicle_category'] ?? '—' }}</td>
                                <td class="px-6 py-3 font-mono-num text-ink-dark">
                                    Tapak: {{ $log->new_values['standard']['min_tread_depth_mm'] ?? '-' }}/{{ $log->new_values['standard']['warning_tread_depth_mm'] ?? '-' }} mm &bull;
                                    Tekanan: {{ $log->new_values['standard']['min_pressure_psi'] ?? '-' }}–{{ $log->new_values['standard']['max_pressure_psi'] ?? '-' }} PSI
                                    (&plusmn;{{ $log->new_values['standard']['pressure_tolerance_percent'] ?? '-' }}%)
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-6 text-center text-ink-muted">Belum ada perubahan standar yang tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
