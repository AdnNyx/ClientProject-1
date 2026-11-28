@extends('layouts.app')

@section('title', 'Riwayat Pengujian Ban')
@section('surface', 'dark')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-white tracking-tight">Riwayat Pengujian Kondisi Ban</h1>
                <p class="mt-1 text-sm text-ink-muted-strong">Rekam jejak inspeksi historis terstruktur (append-only) dengan akses cepat ke laporan A4 & PDF.</p>
            </div>

            <a href="{{ route('inspections.create') }}"
               class="inline-flex items-center justify-center rounded-full bg-brand hover:bg-brand-active text-ink font-semibold text-sm px-6 py-2.5 transition-colors">
                + Pemeriksaan Baru
            </a>
        </div>

        {{-- Multi-Criteria Filter Bar --}}
        <form method="GET" action="{{ route('inspections.index') }}" class="bg-surface-card-dark border border-hairline-dark rounded-lg p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
            <div class="lg:col-span-4">
                <label for="search" class="block text-[11px] font-semibold uppercase tracking-wider text-ink-muted mb-1">Kode Uji / No. Pol / No. KIR</label>
                <input id="search" type="text" name="search" value="{{ $search }}"
                       placeholder="PKB-2026... / B 1420 PKB"
                       class="w-full h-10 px-3 rounded-lg bg-canvas-dark border border-hairline-dark text-sm font-mono-num text-white placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-status-info">
            </div>

            <div class="lg:col-span-2">
                <label for="date_from" class="block text-[11px] font-semibold uppercase tracking-wider text-ink-muted mb-1">Dari Tanggal</label>
                <input id="date_from" type="date" name="date_from" value="{{ $dateFrom }}"
                       class="w-full h-10 px-3 rounded-lg bg-canvas-dark border border-hairline-dark text-sm font-mono-num text-white focus:outline-none focus:ring-2 focus:ring-status-info">
            </div>

            <div class="lg:col-span-2">
                <label for="date_to" class="block text-[11px] font-semibold uppercase tracking-wider text-ink-muted mb-1">Sampai Tanggal</label>
                <input id="date_to" type="date" name="date_to" value="{{ $dateTo }}"
                       class="w-full h-10 px-3 rounded-lg bg-canvas-dark border border-hairline-dark text-sm font-mono-num text-white focus:outline-none focus:ring-2 focus:ring-status-info">
            </div>

            <div class="lg:col-span-2">
                <label for="status" class="block text-[11px] font-semibold uppercase tracking-wider text-ink-muted mb-1">Status</label>
                <select id="status" name="status"
                        class="w-full h-10 px-3 rounded-lg bg-canvas-dark border border-hairline-dark text-sm text-white focus:outline-none focus:ring-2 focus:ring-status-info">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" {{ $status === $st->value ? 'selected' : '' }}>{{ $st->value }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="inspector_id" class="block text-[11px] font-semibold uppercase tracking-wider text-ink-muted mb-1">Petugas</label>
                <select id="inspector_id" name="inspector_id"
                        class="w-full h-10 px-3 rounded-lg bg-canvas-dark border border-hairline-dark text-sm text-white focus:outline-none focus:ring-2 focus:ring-status-info">
                    <option value="">Semua Petugas</option>
                    @foreach($inspectors as $ins)
                        <option value="{{ $ins->id }}" {{ (string) $inspectorId === (string) $ins->id ? 'selected' : '' }}>
                            {{ $ins->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-12 flex justify-end gap-2 pt-1">
                @if($search !== '' || $dateFrom !== '' || $dateTo !== '' || $status !== '' || $inspectorId !== '')
                    <a href="{{ route('inspections.index') }}"
                       class="px-4 h-9 inline-flex items-center rounded-md border border-hairline-dark text-xs font-medium text-ink-muted-strong hover:text-white">
                        Reset Filter
                    </a>
                @endif
                <button type="submit"
                        class="px-5 h-9 rounded-md bg-brand hover:bg-brand-active text-ink text-xs font-semibold transition-colors">
                    Terapkan Filter
                </button>
            </div>
        </form>

        {{-- Table --}}
        <div class="bg-surface-card-dark border border-hairline-dark rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-hairline-dark text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                            <th class="px-5 py-3.5">Kode Uji</th>
                            <th class="px-5 py-3.5">Kendaraan</th>
                            <th class="px-5 py-3.5">Rincian Ban</th>
                            <th class="px-5 py-3.5">Status Akhir</th>
                            <th class="px-5 py-3.5">Petugas Penguji</th>
                            <th class="px-5 py-3.5">Waktu Uji</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline-dark text-sm">
                        @forelse($inspections as $inspection)
                            @php
                                $totalTires = $inspection->tireItems->count();
                                $layakTires = $inspection->tireItems->where('item_status', \App\Enums\EligibilityStatus::LAYAK)->count();
                                $badTires = $inspection->tireItems->where('item_status', \App\Enums\EligibilityStatus::TIDAK_LAYAK)->count();
                            @endphp
                            <tr class="hover:bg-surface-elevated-dark/60 transition-colors">
                                <td class="px-5 py-3.5 font-mono-num font-semibold text-brand">
                                    {{ $inspection->inspection_code }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-mono-num font-semibold text-white">{{ $inspection->vehicle?->plate_number }}</div>
                                    <div class="font-mono-num text-xs text-ink-muted">
                                        {{ $inspection->vehicle?->test_number }} &bull; {{ $inspection->vehicle?->vehicle_category?->label() }}
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 font-mono-num text-xs">
                                    @if($badTires > 0)
                                        <span class="text-status-tidak font-semibold">{{ $badTires }}/{{ $totalTires }} Ban Tidak Layak</span>
                                    @elseif($layakTires === $totalTires)
                                        <span class="text-status-layak">{{ $layakTires }}/{{ $totalTires }} Ban Layak</span>
                                    @else
                                        <span class="text-brand">{{ $layakTires }}/{{ $totalTires }} Layak (Perlu Perhatian)</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <x-status-badge :status="$inspection->overall_status" surface="dark" />
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="text-white">{{ $inspection->inspector?->name }}</div>
                                    <div class="font-mono-num text-xs text-ink-muted">{{ $inspection->inspector?->nip_nrp ?? '—' }}</div>
                                </td>
                                <td class="px-5 py-3.5 font-mono-num text-xs text-ink-muted-strong whitespace-nowrap">
                                    {{ $inspection->inspected_at?->format('d M Y, H:i') }} WIB
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('inspections.show', $inspection) }}"
                                       class="inline-flex items-center px-2.5 py-1.5 rounded-sm text-xs font-medium border border-hairline-dark text-ink-dark hover:bg-surface-elevated-dark">
                                        Detail
                                    </a>
                                    <a href="{{ route('inspections.report', $inspection) }}"
                                       class="inline-flex items-center px-3 py-1.5 rounded-sm text-xs font-semibold bg-brand text-ink hover:bg-brand-active">
                                        Laporan &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-ink-muted">
                                    Belum ada rekaman pengujian yang sesuai dengan filter pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($inspections->hasPages())
                <div class="px-5 py-4 border-t border-hairline-dark">
                    {{ $inspections->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
