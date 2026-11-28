@extends('layouts.app')

@section('title', 'Dashboard Telemetry PKB')
@section('surface', 'dark')

@section('content')
    <div class="space-y-6">
        {{-- Hero Action Strip --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-white tracking-tight">Command Center Pengujian Ban PKB</h1>
                <p class="mt-1 text-sm text-ink-muted-strong">
                    Pemantauan kelayakan ban kendaraan bermotor secara real-time &bull;
                    <span class="font-mono-num">{{ now()->format('d M Y') }}</span>
                    &bull; Hari ini: <span class="font-mono-num text-white font-semibold">{{ number_format($todayCount) }}</span> pengujian
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('inspections.create') }}"
                   class="inline-flex items-center justify-center rounded-full bg-brand hover:bg-brand-active text-ink font-semibold text-sm px-8 py-3.5 transition-colors focus:outline-none focus:ring-2 focus:ring-status-info">
                    + Input Pemeriksaan Baru
                </a>
            </div>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-kpi-card
                title="Total Pengujian Bulan Ini"
                :value="number_format($totalMonthly)"
                tone="default"
                subtitle="Unit terdaftar: {{ number_format($vehicleCount) }} kendaraan" />

            <x-kpi-card
                title="Kendaraan Layak"
                :value="number_format($layakMonthly)"
                tone="layak"
                subtitle="Rasio kelayakan: {{ number_format($layakPercentage, 1) }}%" />

            <x-kpi-card
                title="Perlu Perhatian"
                :value="number_format($perhatianMonthly)"
                tone="perhatian"
                subtitle="Memerlukan penyesuaian/pantauan" />

            <x-kpi-card
                title="Tidak Layak Jalan"
                :value="number_format($tidakLayakMonthly)"
                tone="tidak"
                subtitle="Wajib penggantian/perbaikan ban" />
        </div>

        {{-- Main 8/4 Split --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 bg-surface-card-dark border border-hairline-dark rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-hairline-dark flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-white">Pengujian Terbaru Hari Ini</h2>
                    <a href="{{ route('inspections.index') }}" class="text-xs font-medium text-brand hover:text-brand-active">
                        Lihat Semua Riwayat &rarr;
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-hairline-dark text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                                <th class="px-5 py-3">Kode Uji</th>
                                <th class="px-5 py-3">No. Uji / No. Pol</th>
                                <th class="px-5 py-3">Kategori</th>
                                <th class="px-5 py-3">Status Akhir</th>
                                <th class="px-5 py-3">Waktu</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hairline-dark text-sm">
                            @forelse($recentInspections as $inspection)
                                <tr class="hover:bg-surface-elevated-dark/60 transition-colors">
                                    <td class="px-5 py-3.5 font-mono-num text-brand font-medium">{{ $inspection->inspection_code }}</td>
                                    <td class="px-5 py-3.5">
                                        <div class="font-mono-num text-white font-semibold">{{ $inspection->vehicle?->plate_number }}</div>
                                        <div class="font-mono-num text-xs text-ink-muted">{{ $inspection->vehicle?->test_number }}</div>
                                    </td>
                                    <td class="px-5 py-3.5 text-ink-muted-strong text-xs">{{ $inspection->vehicle?->vehicle_category?->label() }}</td>
                                    <td class="px-5 py-3.5">
                                        <x-status-badge :status="$inspection->overall_status" surface="dark" />
                                    </td>
                                    <td class="px-5 py-3.5 font-mono-num text-xs text-ink-muted-strong whitespace-nowrap">
                                        {{ $inspection->inspected_at?->format('H:i') }} WIB
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <a href="{{ route('inspections.report', $inspection) }}"
                                           class="inline-flex items-center px-2.5 py-1 rounded-sm text-xs font-semibold text-brand hover:bg-brand/10">
                                            Laporan &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-8 text-center text-sm text-ink-muted">
                                        Belum ada pengujian ban yang tercatat hari ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="lg:col-span-4 space-y-4">
                {{-- Rasio Kelayakan Per Kategori Kendaraan --}}
                <div class="bg-surface-card-dark border border-hairline-dark rounded-xl p-5 space-y-4">
                    <div>
                        <h2 class="text-sm font-semibold text-white">Rasio Kelayakan Per Kategori</h2>
                        <p class="mt-0.5 text-xs text-ink-muted">Distribusi bulan berjalan</p>
                    </div>

                    <div class="space-y-3">
                        @foreach($categoryStats as $stat)
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-ink-dark font-medium">{{ $stat['category']->label() }}</span>
                                    <span class="font-mono-num text-ink-muted-strong">
                                        {{ $stat['layak'] }}/{{ $stat['total'] }} Layak ({{ number_format($stat['layak_ratio'], 1) }}%)
                                    </span>
                                </div>
                                <div class="h-1.5 w-full rounded-full bg-canvas-dark overflow-hidden">
                                    <div class="h-full bg-status-layak rounded-full" style="width: {{ min(100, $stat['layak_ratio']) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Pintasan Cepat Pencarian Nomor Uji KIR --}}
                <div class="bg-surface-card-dark border border-hairline-dark rounded-xl p-5">
                    <h2 class="text-sm font-semibold text-white">Pencarian Cepat Nomor Uji KIR</h2>
                    <p class="mt-1 text-xs text-ink-muted-strong">Temukan kendaraan untuk memulai pemeriksaan baru.</p>

                    <form method="GET" action="{{ route('vehicles.index') }}" class="mt-4 space-y-3">
                        <input type="text"
                               name="search"
                               placeholder="Contoh: JKT-20260001 atau B 1420 PKB"
                               class="w-full h-10 px-3 rounded-lg bg-canvas-dark border border-hairline-dark text-sm font-mono-num text-white placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-status-info">
                        <button type="submit"
                                class="w-full h-10 rounded-md bg-surface-elevated-dark hover:bg-hairline-dark text-white text-sm font-medium border border-hairline-dark transition-colors">
                            Cari di Master Kendaraan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
