@extends('layouts.app')

@section('title', 'Input Pemeriksaan Ban Baru')
@section('surface', 'light')

@section('content')
    <div class="max-w-5xl mx-auto space-y-6"
         x-data="inspectionForm({
             vehicles: @js($vehiclesPayload),
             standards: @js($standardsPayload),
             sidewallRules: @js($sidewallRulesPayload),
             initialVehicleId: {{ $preselectedVehicleId }},
             initialPressureUnit: @js(old('pressure_unit', 'PSI')),
             oldTires: @js(old('tires', []))
         })">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-ink tracking-tight">Formulir Pemeriksaan Fisik Kondisi Ban</h1>
                <p class="mt-1 text-sm text-ink-muted">
                    Input hasil pengukuran tekanan angin, kedalaman tapak, dan kondisi dinding ban per posisi roda.
                </p>
            </div>
            <a href="{{ route('inspections.index') }}"
               class="px-4 h-10 inline-flex items-center rounded-md border border-hairline-strong text-sm font-medium text-ink hover:bg-surface-soft-light">
                &larr; Riwayat Pengujian
            </a>
        </div>

        @if($errors->any())
            <x-alert type="error" surface="light" :dismissible="false">
                <p class="font-semibold mb-1">Validasi gagal. Mohon periksa kembali data berikut:</p>
                <ul class="list-disc list-inside space-y-0.5 text-xs">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form method="POST"
              action="{{ route('inspections.store') }}"
              @submit="submitting = true"
              class="space-y-6">
            @csrf

            {{-- Bagian 1: Identitas Kendaraan & Panduan Standar Aktif --}}
            <section class="bg-canvas-light border border-hairline-light rounded-lg p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-hairline-light pb-3">
                    <h2 class="text-base font-semibold text-ink">1. Identitas Kendaraan Uji</h2>
                    <span class="text-xs font-mono-num text-ink-muted">Light Transactional Surface</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <div class="md:col-span-5">
                        <label for="vehicle_search" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">
                            Cari Cepat No. Uji / No. Polisi
                        </label>
                        <input id="vehicle_search"
                               type="text"
                               x-model="vehicleQuery"
                               placeholder="Ketik No. KIR atau No. Pol..."
                               class="w-full h-10 px-3.5 rounded-md border border-hairline-strong text-sm font-mono-num text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                    </div>

                    <div class="md:col-span-7">
                        <label for="vehicle_id" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">
                            Pilih Kendaraan Bermotor <span class="text-status-tidak">*</span>
                        </label>
                        <select id="vehicle_id"
                                name="vehicle_id"
                                x-model.number="selectedVehicleId"
                                @change="onVehicleChange()"
                                required
                                class="w-full h-10 px-3 rounded-md border border-hairline-strong bg-white text-sm text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                            <option value="0">-- Pilih Kendaraan Berdasarkan No. Uji KIR / No. Polisi --</option>
                            <template x-for="v in filteredVehicles" :key="v.id">
                                <option :value="v.id" x-text="`${v.test_number} | ${v.plate_number} — ${v.brand} ${v.model} (${v.tire_count} Roda)`"></option>
                            </template>
                        </select>
                    </div>
                </div>

                {{-- Ringkasan Kendaraan & Standar Aktif --}}
                <template x-if="selectedVehicle">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-2">
                        <div class="bg-surface-soft-light border border-hairline-light rounded-lg p-4 space-y-2 text-xs">
                            <div class="font-semibold uppercase tracking-wider text-ink-muted">Spesifikasi Kendaraan Terpilih</div>
                            <div class="grid grid-cols-2 gap-y-1.5 gap-x-4 text-sm">
                                <div><span class="text-ink-muted text-xs block">No. Uji KIR</span><span class="font-mono-num font-semibold text-ink" x-text="selectedVehicle.test_number"></span></div>
                                <div><span class="text-ink-muted text-xs block">No. Polisi</span><span class="font-mono-num font-semibold text-ink" x-text="selectedVehicle.plate_number"></span></div>
                                <div><span class="text-ink-muted text-xs block">Kategori</span><span class="font-medium text-ink" x-text="selectedVehicle.vehicle_category_label"></span></div>
                                <div><span class="text-ink-muted text-xs block">Konfigurasi</span><span class="font-mono-num text-ink" x-text="`${selectedVehicle.axle_count} Sumbu / ${selectedVehicle.tire_count} Roda`"></span></div>
                            </div>
                        </div>

                        <template x-if="activeStandard">
                            <div class="bg-surface-soft-light border border-hairline-light rounded-lg p-4 space-y-2 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-semibold uppercase tracking-wider text-ink-muted">Standar Kelayakan Aktif</span>
                                    <span class="px-2 py-0.5 rounded-sm bg-[#E6F9F1] text-[#0A8A56] font-mono-num font-semibold">TERKONFIGURASI</span>
                                </div>
                                <div class="grid grid-cols-2 gap-y-1.5 gap-x-4 text-sm">
                                    <div>
                                        <span class="text-ink-muted text-xs block">Tapak Min. / Peringatan</span>
                                        <span class="font-mono-num font-semibold text-ink" x-text="`${activeStandard.min_tread_depth_mm.toFixed(2)} / ${activeStandard.warning_tread_depth_mm.toFixed(2)} mm`"></span>
                                    </div>
                                    <div>
                                        <span class="text-ink-muted text-xs block">Tekanan Ideal (PSI)</span>
                                        <span class="font-mono-num font-semibold text-ink" x-text="`${activeStandard.min_pressure_psi.toFixed(2)} – ${activeStandard.max_pressure_psi.toFixed(2)} PSI`"></span>
                                    </div>
                                    <div class="col-span-2">
                                        <span class="text-ink-muted text-xs block">Zona Toleransi (&plusmn;<span x-text="activeStandard.pressure_tolerance_percent.toFixed(0)"></span>%)</span>
                                        <span class="font-mono-num text-xs text-ink" x-text="`${activeStandard.low_tolerance_psi.toFixed(2)} – ${activeStandard.high_tolerance_psi.toFixed(2)} PSI`"></span>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template x-if="!activeStandard">
                            <div class="bg-[#FDECEF] border border-[#F6465D]/50 rounded-lg p-4 text-xs text-[#9E1629]">
                                <p class="font-semibold">Standar Kelayakan Belum Tersedia</p>
                                <p class="mt-1">Kategori kendaraan ini belum memiliki standar aktif. Hubungi Supervisor PKB sebelum menyimpan pengujian.</p>
                            </div>
                        </template>
                    </div>
                </template>
            </section>

            {{-- Bagian 2: Panel Pengukuran Fisik Per Roda --}}
            <section class="bg-canvas-light border border-hairline-light rounded-lg p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-hairline-light pb-3">
                    <div>
                        <h2 class="text-base font-semibold text-ink">2. Pengukuran Fisik Per Posisi Ban</h2>
                        <p class="text-xs text-ink-muted">Jumlah kartu roda menyesuaikan konfigurasi kendaraan yang dipilih.</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Satuan Tekanan:</span>
                        <div class="inline-flex rounded-md border border-hairline-strong overflow-hidden">
                            <label class="cursor-pointer">
                                <input type="radio" name="pressure_unit" value="PSI" x-model="pressureUnit" class="sr-only">
                                <span class="block px-3.5 py-1.5 text-xs font-mono-num font-semibold"
                                      :class="pressureUnit === 'PSI' ? 'bg-brand text-ink' : 'bg-white text-ink-muted hover:bg-surface-soft-light'">
                                    PSI
                                </span>
                            </label>
                            <label class="cursor-pointer border-l border-hairline-strong">
                                <input type="radio" name="pressure_unit" value="kPa" x-model="pressureUnit" class="sr-only">
                                <span class="block px-3.5 py-1.5 text-xs font-mono-num font-semibold"
                                      :class="pressureUnit === 'kPa' ? 'bg-brand text-ink' : 'bg-white text-ink-muted hover:bg-surface-soft-light'">
                                    kPa
                                </span>
                            </label>
                        </div>
                    </div>
                </div>

                <template x-if="tires.length === 0">
                    <div class="rounded-lg border border-dashed border-hairline-strong p-8 text-center text-sm text-ink-muted">
                        Silakan pilih kendaraan terlebih dahulu untuk menampilkan panel input posisi ban.
                    </div>
                </template>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4" x-show="tires.length > 0">
                    <template x-for="(tire, index) in tires" :key="`${selectedVehicleId}-${tire.tire_position}-${index}`">
                        <div class="border border-hairline-light rounded-lg p-4 bg-surface-soft-light/60 space-y-3.5">
                            <div class="flex items-center justify-between gap-2 border-b border-hairline-light pb-2.5">
                                <div>
                                    <span class="inline-block font-mono-num text-xs font-bold px-2 py-0.5 rounded bg-ink text-white" x-text="tire.tire_position"></span>
                                    <span class="ml-2 text-sm font-semibold text-ink" x-text="tire.label"></span>
                                </div>

                                {{-- Live Preview Badge (Assistive) --}}
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-sm border text-[11px] font-mono-num font-semibold uppercase"
                                      :class="badgeClass(previewItemStatus(tire))"
                                      x-text="statusLabel(previewItemStatus(tire))">
                                </span>
                            </div>

                            <input type="hidden" :name="`tires[${index}][tire_position]`" :value="tire.tire_position">

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label :for="`pressure_${index}`" class="block text-xs font-semibold text-ink-muted mb-1">
                                        Tekanan Angin (<span x-text="pressureUnit"></span>) <span class="text-status-tidak">*</span>
                                    </label>
                                    <input :id="`pressure_${index}`"
                                           :name="`tires[${index}][pressure_value]`"
                                           type="number"
                                           step="0.01"
                                           min="0"
                                           :max="pressureUnit === 'kPa' ? 1380 : 200"
                                           x-model="tire.pressure_value"
                                           required
                                           placeholder="0.00"
                                           class="w-full h-10 px-3 rounded-md border border-hairline-strong bg-white text-base font-mono-num text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                                    <p class="mt-1 text-[11px] font-mono-num text-ink-muted" x-text="convertedReadout(tire.pressure_value)"></p>
                                </div>

                                <div>
                                    <label :for="`tread_${index}`" class="block text-xs font-semibold text-ink-muted mb-1">
                                        Kedalaman Tapak (mm) <span class="text-status-tidak">*</span>
                                    </label>
                                    <input :id="`tread_${index}`"
                                           :name="`tires[${index}][tread_depth_mm]`"
                                           type="number"
                                           step="0.01"
                                           min="0"
                                           max="30"
                                           x-model="tire.tread_depth_mm"
                                           required
                                           placeholder="0.00"
                                           class="w-full h-10 px-3 rounded-md border border-hairline-strong bg-white text-base font-mono-num text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                                    <p class="mt-1 text-[11px] text-ink-muted">Rentang wajar: 0.00 – 30.00 mm</p>
                                </div>
                            </div>

                            <div>
                                <label :for="`sidewall_${index}`" class="block text-xs font-semibold text-ink-muted mb-1">
                                    Kondisi Dinding Samping (Sidewall) <span class="text-status-tidak">*</span>
                                </label>
                                <select :id="`sidewall_${index}`"
                                        :name="`tires[${index}][sidewall_condition]`"
                                        x-model="tire.sidewall_condition"
                                        required
                                        class="w-full h-10 px-3 rounded-md border border-hairline-strong bg-white text-sm text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                                    @foreach($sidewallConditions as $condition)
                                        <option value="{{ $condition->value }}">{{ $condition->label() }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label :for="`notes_${index}`" class="block text-xs font-semibold text-ink-muted mb-1">
                                    Catatan Visual Ban (Opsional)
                                </label>
                                <input :id="`notes_${index}`"
                                       :name="`tires[${index}][notes]`"
                                       type="text"
                                       maxlength="200"
                                       x-model="tire.notes"
                                       placeholder="Misal: Tambalan di area bahu luar"
                                       class="w-full h-9 px-3 rounded-md border border-hairline-strong bg-white text-xs text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                            </div>
                        </div>
                    </template>
                </div>
            </section>

            {{-- Bagian 3: Pratinjau Keputusan Akhir, Catatan Umum & Simpan --}}
            <section class="bg-canvas-light border border-hairline-light rounded-lg p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-hairline-light pb-3">
                    <h2 class="text-base font-semibold text-ink">3. Catatan Umum & Pengesahan Pengujian</h2>
                    <div class="flex items-center gap-2" x-show="tires.length > 0">
                        <span class="text-xs text-ink-muted">Estimasi Status Kendaraan:</span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-sm border text-xs font-mono-num font-bold uppercase"
                              :class="badgeClass(previewOverallStatus())"
                              x-text="statusLabel(previewOverallStatus())">
                        </span>
                    </div>
                </div>

                <div>
                    <label for="summary_notes" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">
                        Catatan Pemeriksaan Umum
                    </label>
                    <textarea id="summary_notes"
                              name="summary_notes"
                              rows="3"
                              maxlength="1000"
                              placeholder="Ringkasan temuan teknis petugas penguji di jalur uji..."
                              class="w-full p-3 rounded-md border border-hairline-strong text-sm text-ink focus:outline-none focus:ring-2 focus:ring-status-info">{{ old('summary_notes') }}</textarea>
                </div>

                <div class="pt-3 border-t border-hairline-light flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <p class="text-xs text-ink-muted">
                        Keputusan resmi dihitung oleh server dan snapshot standar akan dikunci permanen pada laporan.
                    </p>
                    <button type="submit"
                            x-bind:disabled="submitting || tires.length === 0 || !activeStandard"
                            class="px-6 py-3 rounded-md bg-brand hover:bg-brand-active disabled:opacity-50 disabled:cursor-not-allowed text-ink font-semibold text-sm transition-colors focus:outline-none focus:ring-2 focus:ring-status-info">
                        <span x-show="!submitting">Validasi & Simpan Hasil Pengujian</span>
                        <span x-show="submitting" x-cloak>Menyimpan Pengujian...</span>
                    </button>
                </div>
            </section>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    function inspectionForm(config) {
        return {
            vehicles: config.vehicles || [],
            standards: config.standards || {},
            sidewallRules: config.sidewallRules || {},
            vehicleQuery: '',
            selectedVehicleId: Number(config.initialVehicleId || 0),
            pressureUnit: config.initialPressureUnit || 'PSI',
            tires: [],
            submitting: false,

            init() {
                if (this.selectedVehicleId > 0) {
                    this.buildTiresForVehicle(config.oldTires || []);
                }
            },

            get filteredVehicles() {
                const q = this.vehicleQuery.trim().toLowerCase();
                if (!q) {
                    return this.vehicles;
                }
                return this.vehicles.filter((v) =>
                    v.test_number.toLowerCase().includes(q) ||
                    v.plate_number.toLowerCase().includes(q) ||
                    v.brand.toLowerCase().includes(q) ||
                    v.model.toLowerCase().includes(q)
                );
            },

            get selectedVehicle() {
                return this.vehicles.find((v) => Number(v.id) === Number(this.selectedVehicleId)) || null;
            },

            get activeStandard() {
                if (!this.selectedVehicle) {
                    return null;
                }
                return this.standards[this.selectedVehicle.vehicle_category] || null;
            },

            onVehicleChange() {
                this.buildTiresForVehicle([]);
            },

            buildTiresForVehicle(oldTires) {
                const vehicle = this.selectedVehicle;
                if (!vehicle) {
                    this.tires = [];
                    return;
                }

                const oldByPos = {};
                if (Array.isArray(oldTires)) {
                    oldTires.forEach((row) => {
                        if (row && row.tire_position) {
                            oldByPos[row.tire_position] = row;
                        }
                    });
                }

                this.tires = vehicle.positions.map((pos) => {
                    const prev = oldByPos[pos.code] || {};
                    return {
                        tire_position: pos.code,
                        label: pos.label,
                        pressure_value: prev.pressure_value ?? '',
                        tread_depth_mm: prev.tread_depth_mm ?? '',
                        sidewall_condition: prev.sidewall_condition ?? 'normal',
                        notes: prev.notes ?? '',
                    };
                });
            },

            convertedReadout(val) {
                if (val === '' || val === null || Number.isNaN(Number(val))) {
                    return this.pressureUnit === 'PSI' ? 'Konversi: — kPa' : 'Konversi: — PSI';
                }
                if (this.pressureUnit === 'PSI') {
                    return `Konversi: ${window.pkbUnitConverter.psiToKpa(val)} kPa`;
                }
                return `Konversi: ${window.pkbUnitConverter.kpaToPsi(val)} PSI`;
            },

            toPsi(val) {
                const num = parseFloat(val);
                if (Number.isNaN(num)) return null;
                if (this.pressureUnit === 'PSI') return Math.round(num * 100) / 100;
                return Math.round(num * 0.145038 * 100) / 100;
            },

            previewItemStatus(tire) {
                const std = this.activeStandard;
                if (!std) return 'BELUM_DINILAI';

                const scores = { LAYAK: 1, PERLU_PERHATIAN: 2, TIDAK_LAYAK: 3 };
                let worst = 'LAYAK';

                const pickWorst = (candidate) => {
                    if ((scores[candidate] || 0) > (scores[worst] || 0)) {
                        worst = candidate;
                    }
                };

                if (tire.tread_depth_mm !== '' && !Number.isNaN(parseFloat(tire.tread_depth_mm))) {
                    const depth = Math.round(parseFloat(tire.tread_depth_mm) * 100) / 100;
                    if (depth < std.min_tread_depth_mm) {
                        pickWorst('TIDAK_LAYAK');
                    } else if (depth < std.warning_tread_depth_mm) {
                        pickWorst('PERLU_PERHATIAN');
                    }
                }

                const psi = this.toPsi(tire.pressure_value);
                if (psi !== null) {
                    if (psi < std.low_tolerance_psi || psi > std.high_tolerance_psi) {
                        pickWorst('TIDAK_LAYAK');
                    } else if (psi < std.min_pressure_psi || psi > std.max_pressure_psi) {
                        pickWorst('PERLU_PERHATIAN');
                    }
                }

                const swRule = this.sidewallRules[tire.sidewall_condition];
                if (swRule && swRule.resulting_status) {
                    pickWorst(swRule.resulting_status);
                }

                return worst;
            },

            previewOverallStatus() {
                if (this.tires.length === 0) return 'BELUM_DINILAI';
                const scores = { LAYAK: 1, PERLU_PERHATIAN: 2, TIDAK_LAYAK: 3 };
                let worst = 'LAYAK';

                this.tires.forEach((tire) => {
                    const st = this.previewItemStatus(tire);
                    if ((scores[st] || 0) > (scores[worst] || 0)) {
                        worst = st;
                    }
                });

                return worst;
            },

            statusLabel(status) {
                return {
                    LAYAK: 'LAYAK',
                    PERLU_PERHATIAN: 'PERLU PERHATIAN',
                    TIDAK_LAYAK: 'TIDAK LAYAK',
                    BELUM_DINILAI: 'MENUNGGU DATA',
                }[status] || status;
            },

            badgeClass(status) {
                return {
                    LAYAK: 'bg-[#E6F9F1] text-[#0A8A56] border-[#0ECB81]/50',
                    PERLU_PERHATIAN: 'bg-[#FEF7DB] text-[#8F6A00] border-[#F0B90B]/60',
                    TIDAK_LAYAK: 'bg-[#FDECEF] text-[#B91C32] border-[#F6465D]/50',
                }[status] || 'bg-surface-soft-light text-ink-muted border-hairline-strong';
            },
        };
    }
</script>
@endpush
