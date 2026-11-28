@extends('layouts.app')

@section('title', 'Detail Pengujian ' . $inspection->inspection_code)
@section('surface', 'dark')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-semibold text-white font-mono-num tracking-tight">{{ $inspection->inspection_code }}</h1>
                    <x-status-badge :status="$inspection->overall_status" surface="dark" size="md" />
                </div>
                <p class="mt-1 text-sm text-ink-muted-strong">
                    Diperiksa pada <span class="font-mono-num">{{ $inspection->inspected_at?->format('d M Y, H:i') }} WIB</span>
                    oleh <span class="text-white font-medium">{{ $inspection->inspector?->name }}</span>
                    @if($inspection->inspector?->nip_nrp)
                        (<span class="font-mono-num">{{ $inspection->inspector->nip_nrp }}</span>)
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('inspections.index') }}"
                   class="px-4 h-10 inline-flex items-center rounded-md border border-hairline-dark text-sm text-ink-dark hover:bg-surface-card-dark">
                    &larr; Riwayat
                </a>
                <a href="{{ route('inspections.report', $inspection) }}"
                   class="px-5 h-10 inline-flex items-center rounded-md bg-brand hover:bg-brand-active text-ink text-sm font-semibold">
                    Cetak Laporan A4
                </a>
                <a href="{{ route('inspections.report.pdf', $inspection) }}"
                   class="px-4 h-10 inline-flex items-center rounded-md border border-brand/40 text-brand hover:bg-brand/10 text-sm font-medium">
                    Unduh PDF
                </a>
            </div>
        </div>

        {{-- Identitas Kendaraan & Snapshot Standar --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="bg-surface-card-dark border border-hairline-dark rounded-xl p-5 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Identitas Kendaraan</h2>
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div><span class="text-xs text-ink-muted block">Nomor Uji (KIR)</span><span class="font-mono-num font-semibold text-brand">{{ $inspection->vehicle?->test_number }}</span></div>
                    <div><span class="text-xs text-ink-muted block">Nomor Polisi</span><span class="font-mono-num font-semibold text-white">{{ $inspection->vehicle?->plate_number }}</span></div>
                    <div><span class="text-xs text-ink-muted block">Nomor Rangka</span><span class="font-mono-num text-xs text-ink-dark">{{ $inspection->vehicle?->chassis_number }}</span></div>
                    <div><span class="text-xs text-ink-muted block">Kategori</span><span class="text-white">{{ $inspection->vehicle?->vehicle_category?->label() }}</span></div>
                    <div><span class="text-xs text-ink-muted block">Merek / Model</span><span class="text-white">{{ $inspection->vehicle?->brand }} {{ $inspection->vehicle?->model }} ({{ $inspection->vehicle?->manufacture_year }})</span></div>
                    <div><span class="text-xs text-ink-muted block">Konfigurasi</span><span class="font-mono-num text-ink-dark">{{ $inspection->vehicle?->axle_count }} Sumbu / {{ $inspection->vehicle?->tire_count }} Roda</span></div>
                </div>
            </div>

            <div class="bg-surface-card-dark border border-hairline-dark rounded-xl p-5 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Snapshot Standar Historis Saat Pengujian</h2>
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div>
                        <span class="text-xs text-ink-muted block">Tapak Min. Mutlak</span>
                        <span class="font-mono-num text-white font-semibold">{{ $snapshot['min_tread_depth_mm'] ?? '-' }} mm</span>
                    </div>
                    <div>
                        <span class="text-xs text-ink-muted block">Ambang Peringatan Tapak</span>
                        <span class="font-mono-num text-white font-semibold">{{ $snapshot['warning_tread_depth_mm'] ?? '-' }} mm</span>
                    </div>
                    <div>
                        <span class="text-xs text-ink-muted block">Tekanan Ideal (PSI)</span>
                        <span class="font-mono-num text-white font-semibold">{{ $snapshot['min_pressure_psi'] ?? '-' }} – {{ $snapshot['max_pressure_psi'] ?? '-' }} PSI</span>
                    </div>
                    <div>
                        <span class="text-xs text-ink-muted block">Zona Toleransi (&plusmn;{{ $snapshot['pressure_tolerance_percent'] ?? '-' }}%)</span>
                        <span class="font-mono-num text-ink-dark">{{ $snapshot['low_tolerance_psi'] ?? '-' }} – {{ $snapshot['high_tolerance_psi'] ?? '-' }} PSI</span>
                    </div>
                </div>
                @if($inspection->summary_notes)
                    <div class="pt-2 border-t border-hairline-dark text-xs text-ink-muted-strong">
                        <span class="font-semibold text-white">Catatan Umum:</span> {{ $inspection->summary_notes }}
                    </div>
                @endif
            </div>
        </div>

        {{-- Tabel Detail Roda --}}
        <div class="bg-surface-card-dark border border-hairline-dark rounded-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-hairline-dark">
                <h2 class="text-sm font-semibold text-white">Hasil Pengukuran Per Posisi Roda</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-hairline-dark text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                            <th class="px-5 py-3">Posisi</th>
                            <th class="px-5 py-3 text-right">Tekanan (PSI)</th>
                            <th class="px-5 py-3 text-right">Tekanan (kPa)</th>
                            <th class="px-5 py-3 text-right">Tapak (mm)</th>
                            <th class="px-5 py-3">Kondisi Sidewall</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Evaluasi & Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline-dark text-sm">
                        @foreach($sortedItems as $item)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <span class="font-mono-num font-semibold text-brand">{{ $item->tire_position->value }}</span>
                                    <div class="text-xs text-ink-muted">{{ $item->tire_position->label() }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono-num text-white">{{ number_format((float) $item->pressure_psi, 2) }}</td>
                                <td class="px-5 py-3.5 text-right font-mono-num text-ink-muted-strong">{{ number_format((float) $item->pressure_kpa, 2) }}</td>
                                <td class="px-5 py-3.5 text-right font-mono-num text-white">{{ number_format((float) $item->tread_depth_mm, 2) }}</td>
                                <td class="px-5 py-3.5 text-ink-dark">{{ $item->sidewall_condition->label() }}</td>
                                <td class="px-5 py-3.5">
                                    <x-status-badge :status="$item->item_status" surface="dark" />
                                </td>
                                <td class="px-5 py-3.5 text-xs text-ink-muted-strong max-w-xs break-words">
                                    {{ $item->evaluation_notes ?? 'Memenuhi seluruh parameter kelayakan.' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
