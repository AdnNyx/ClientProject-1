@extends('layouts.print')

@section('title', 'Laporan Resmi PKB — ' . $inspection->inspection_code)

@section('toolbar')
    <div class="flex items-center gap-3">
        <a href="{{ route('inspections.index') }}"
           class="px-3.5 h-9 inline-flex items-center rounded-md border border-hairline-dark text-xs font-medium text-ink-dark hover:bg-surface-card-dark">
            &larr; Kembali ke Riwayat
        </a>
        <span class="hidden sm:inline font-mono-num text-xs text-ink-muted-strong">
            Dokumen: <strong class="text-white">{{ $inspection->inspection_code }}</strong>
        </span>
    </div>

    <div class="flex items-center gap-2.5">
        <button type="button"
                onclick="window.print()"
                class="px-4 h-9 inline-flex items-center rounded-md bg-brand hover:bg-brand-active text-ink text-xs font-semibold transition-colors">
            Cetak Laporan (Print)
        </button>
        <a href="{{ route('inspections.report.pdf', $inspection) }}"
           class="px-4 h-9 inline-flex items-center rounded-md border border-brand/50 text-brand hover:bg-brand/10 text-xs font-semibold transition-colors">
            Unduh PDF Resmi
        </a>
    </div>
@endsection

@section('content')
    <div class="space-y-5 text-ink">
        {{-- 1. Kop Instansi Resmi --}}
        <header class="border-b-2 border-ink pb-3 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="h-12 w-12 rounded border-2 border-ink flex items-center justify-center font-mono-num font-bold text-sm">
                    PKB
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-widest text-ink-muted">Pemerintah Daerah &bull; Dinas Perhubungan</p>
                    <h1 class="text-base font-bold uppercase tracking-tight text-ink">Unit Pelaksana Teknis Pengujian Kendaraan Bermotor (UPT PKB)</h1>
                    <p class="text-[11px] text-ink-muted">Sistem Digitalisasi Pemeriksaan Kondisi Fisik Ban Kendaraan Bermotor</p>
                </div>
            </div>
            <div class="text-right font-mono-num text-xs">
                <div class="text-[10px] uppercase text-ink-muted">Kode Dokumen Uji</div>
                <div class="font-bold text-sm text-ink">{{ $inspection->inspection_code }}</div>
            </div>
        </header>

        {{-- 2. Judul Dokumen & Waktu Uji --}}
        <div class="text-center py-1">
            <h2 class="text-sm font-bold uppercase tracking-wide text-ink">
                LAPORAN HASIL PEMERIKSAAN FISIK KONDISI BAN KENDARAAN BERMOTOR
            </h2>
            <p class="text-xs font-mono-num text-ink-muted mt-0.5">
                Waktu Pengesahan: {{ $inspection->inspected_at?->format('d M Y, H:i') }} WIB
            </p>
        </div>

        {{-- 3. Blok Informasi Kendaraan (2 Kolom) --}}
        <section class="border border-hairline-light rounded p-3.5 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div class="space-y-1.5">
                <div class="flex justify-between gap-2 border-b border-hairline-light pb-1">
                    <span class="text-ink-muted">Nomor Uji (KIR)</span>
                    <span class="font-mono-num font-semibold text-ink">{{ $inspection->vehicle?->test_number ?? '-' }}</span>
                </div>
                <div class="flex justify-between gap-2 border-b border-hairline-light pb-1">
                    <span class="text-ink-muted">Nomor Polisi (TNKB)</span>
                    <span class="font-mono-num font-semibold text-ink">{{ $inspection->vehicle?->plate_number ?? '-' }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-ink-muted">Nomor Rangka (VIN)</span>
                    <span class="font-mono-num font-medium text-ink">{{ $inspection->vehicle?->chassis_number ?? '-' }}</span>
                </div>
            </div>

            <div class="space-y-1.5">
                <div class="flex justify-between gap-2 border-b border-hairline-light pb-1">
                    <span class="text-ink-muted">Kategori Kendaraan</span>
                    <span class="font-semibold text-ink">{{ $inspection->vehicle?->vehicle_category?->label() ?? '-' }}</span>
                </div>
                <div class="flex justify-between gap-2 border-b border-hairline-light pb-1">
                    <span class="text-ink-muted">Merek / Tipe / Tahun</span>
                    <span class="font-medium text-ink">
                        {{ $inspection->vehicle?->brand ?? '-' }} {{ $inspection->vehicle?->model ?? '' }} ({{ $inspection->vehicle?->manufacture_year ?? '-' }})
                    </span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-ink-muted">Konfigurasi Sumbu & Roda</span>
                    <span class="font-mono-num font-medium text-ink">
                        {{ $inspection->vehicle?->axle_count ?? '-' }} Sumbu / {{ $inspection->vehicle?->tire_count ?? '-' }} Roda
                    </span>
                </div>
            </div>
        </section>

        {{-- 4. Kotak Keputusan Status Kelayakan Akhir & Snapshot Standar --}}
        <section class="border border-hairline-strong rounded p-3.5 bg-surface-soft-light flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Keputusan Status Kelayakan Akhir</div>
                <div class="mt-1.5">
                    <x-status-badge :status="$inspection->overall_status" surface="light" size="lg" />
                </div>
            </div>

            <div class="text-[11px] font-mono-num text-ink space-y-0.5 sm:text-right">
                <div class="font-sans font-semibold text-ink-muted uppercase tracking-wider">Referensi Standar Historis (Snapshot)</div>
                <div>
                    Tapak Min. Mutlak: <strong>{{ $snapshot['min_tread_depth_mm'] ?? '-' }} mm</strong>
                    &bull; Peringatan: <strong>{{ $snapshot['warning_tread_depth_mm'] ?? '-' }} mm</strong>
                </div>
                <div>
                    Tekanan Ideal: <strong>{{ $snapshot['min_pressure_psi'] ?? '-' }} – {{ $snapshot['max_pressure_psi'] ?? '-' }} PSI</strong>
                    (Toleransi &plusmn;{{ $snapshot['pressure_tolerance_percent'] ?? '-' }}%:
                    {{ $snapshot['low_tolerance_psi'] ?? '-' }} – {{ $snapshot['high_tolerance_psi'] ?? '-' }} PSI)
                </div>
            </div>
        </section>

        {{-- 5. Tabel Rincian Hasil Pemeriksaan Per Roda --}}
        <section>
            <table class="tire-report-table text-xs">
                <thead>
                    <tr class="bg-surface-soft-light text-ink font-semibold uppercase tracking-wider text-[10px]">
                        <th class="text-center w-8">No</th>
                        <th>Posisi Ban</th>
                        <th class="text-right">Tekanan (PSI / kPa)</th>
                        <th class="text-right">Tapak (mm)</th>
                        <th>Kondisi Sidewall</th>
                        <th class="text-center">Status Ban</th>
                        <th>Keterangan Evaluasi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sortedItems as $idx => $item)
                        <tr>
                            <td class="text-center font-mono-num">{{ $idx + 1 }}</td>
                            <td>
                                <strong class="font-mono-num">{{ $item->tire_position->value }}</strong>
                                <div class="text-[10px] text-ink-muted">{{ $item->tire_position->label() }}</div>
                            </td>
                            <td class="text-right font-mono-num whitespace-nowrap">
                                <strong>{{ number_format((float) $item->pressure_psi, 2) }} PSI</strong>
                                <div class="text-[10px] text-ink-muted">{{ number_format((float) $item->pressure_kpa, 2) }} kPa</div>
                            </td>
                            <td class="text-right font-mono-num font-semibold whitespace-nowrap">
                                {{ number_format((float) $item->tread_depth_mm, 2) }} mm
                            </td>
                            <td>{{ $item->sidewall_condition->label() }}</td>
                            <td class="text-center whitespace-nowrap">
                                <x-status-badge :status="$item->item_status" surface="light" />
                            </td>
                            <td class="notes-cell text-[11px]">
                                {{ $item->evaluation_notes ?? 'Memenuhi standar kelayakan.' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        {{-- 6. Catatan Umum & Blok Pengesahan Tanda Tangan --}}
        <section class="border border-hairline-light rounded p-3 text-xs">
            <div class="font-semibold uppercase tracking-wider text-[10px] text-ink-muted mb-1">Catatan Pemeriksaan Petugas</div>
            <p class="text-ink leading-relaxed break-words">
                {{ $inspection->summary_notes ?: 'Tidak ada catatan tambahan dari petugas penguji.' }}
            </p>
        </section>

        <section class="signature-block pt-4 grid grid-cols-2 gap-8 text-xs text-center">
            <div>
                <p class="text-ink-muted">Mengetahui,</p>
                <p class="font-semibold text-ink">Kepala Unit / Supervisor PKB</p>
                <div class="h-16"></div>
                <p class="font-semibold text-ink underline">( ................................................ )</p>
                <p class="text-[11px] font-mono-num text-ink-muted mt-0.5">NIP. ........................................</p>
            </div>

            <div>
                <p class="text-ink-muted">Disahkan pada {{ $inspection->inspected_at?->format('d M Y') }},</p>
                <p class="font-semibold text-ink">Petugas Penguji Kendaraan Bermotor</p>
                <div class="h-16"></div>
                <p class="font-semibold text-ink underline">{{ $inspection->inspector?->name ?? '-' }}</p>
                <p class="text-[11px] font-mono-num text-ink-muted mt-0.5">
                    NIP/NRP: {{ $inspection->inspector?->nip_nrp ?? '—' }}
                </p>
            </div>
        </section>
    </div>
@endsection
