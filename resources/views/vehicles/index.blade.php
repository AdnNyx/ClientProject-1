@extends('layouts.app')

@section('title', 'Master Kendaraan Bermotor')
@section('surface', 'dark')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-white tracking-tight">Data Master Kendaraan Bermotor</h1>
                <p class="mt-1 text-sm text-ink-muted-strong">Registrasi nomor uji KIR, TNKB, nomor rangka, dan konfigurasi sumbu/roda.</p>
            </div>

            <a href="{{ route('vehicles.create') }}"
               class="inline-flex items-center justify-center h-10 px-5 rounded-md bg-brand hover:bg-brand-active text-ink text-sm font-semibold transition-colors">
                + Tambah Kendaraan
            </a>
        </div>

        {{-- Search & Filter Bar --}}
        <form method="GET" action="{{ route('vehicles.index') }}" class="bg-surface-card-dark border border-hairline-dark rounded-lg p-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-6">
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari No. Uji KIR / No. Polisi / No. Rangka / Merek..."
                       class="w-full h-10 px-3.5 rounded-lg bg-canvas-dark border border-hairline-dark text-sm text-white placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-status-info">
            </div>
            <div class="sm:col-span-4">
                <select name="category"
                        class="w-full h-10 px-3 rounded-lg bg-canvas-dark border border-hairline-dark text-sm text-white focus:outline-none focus:ring-2 focus:ring-status-info">
                    <option value="">Semua Kategori Kendaraan</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->value }}" {{ $category === $cat->value ? 'selected' : '' }}>
                            {{ $cat->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 h-10 rounded-md bg-brand hover:bg-brand-active text-ink text-sm font-semibold transition-colors">
                    Cari
                </button>
                @if($search !== '' || $category !== '')
                    <a href="{{ route('vehicles.index') }}" class="inline-flex items-center justify-center px-3 h-10 rounded-md border border-hairline-dark text-xs text-ink-muted-strong hover:text-white">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        {{-- Vehicles Table --}}
        <div class="bg-surface-card-dark border border-hairline-dark rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-hairline-dark text-[11px] font-semibold uppercase tracking-wider text-ink-muted">
                            <th class="px-5 py-3.5">No. Uji (KIR)</th>
                            <th class="px-5 py-3.5">No. Polisi</th>
                            <th class="px-5 py-3.5">No. Rangka (VIN)</th>
                            <th class="px-5 py-3.5">Kategori & Unit</th>
                            <th class="px-5 py-3.5">Konfigurasi</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline-dark text-sm">
                        @forelse($vehicles as $vehicle)
                            <tr class="hover:bg-surface-elevated-dark/60 transition-colors">
                                <td class="px-5 py-3.5 font-mono-num font-medium text-brand">{{ $vehicle->test_number }}</td>
                                <td class="px-5 py-3.5 font-mono-num font-semibold text-white">{{ $vehicle->plate_number }}</td>
                                <td class="px-5 py-3.5 font-mono-num text-xs text-ink-muted-strong">{{ $vehicle->chassis_number }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="text-white font-medium">{{ $vehicle->brand }} {{ $vehicle->model }} ({{ $vehicle->manufacture_year }})</div>
                                    <div class="text-xs text-ink-muted">{{ $vehicle->vehicle_category->label() }}</div>
                                </td>
                                <td class="px-5 py-3.5 font-mono-num text-xs text-ink-dark">
                                    {{ $vehicle->axle_count }} Sumbu / {{ $vehicle->tire_count }} Roda
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                    @if(Route::has('inspections.create'))
                                        <a href="{{ route('inspections.create', ['vehicle_id' => $vehicle->id]) }}"
                                           class="inline-flex items-center px-2.5 py-1.5 rounded-sm text-xs font-semibold bg-brand/15 text-brand border border-brand/30 hover:bg-brand/25">
                                            Uji Ban
                                        </a>
                                    @endif

                                    <a href="{{ route('vehicles.edit', $vehicle) }}"
                                       class="inline-flex items-center px-2.5 py-1.5 rounded-sm text-xs font-medium border border-hairline-dark text-ink-dark hover:bg-surface-elevated-dark">
                                        Ubah
                                    </a>

                                    @if(Route::has('inspections.index'))
                                        <a href="{{ route('inspections.index', ['search' => $vehicle->test_number]) }}"
                                           class="inline-flex items-center px-2.5 py-1.5 rounded-sm text-xs font-medium border border-hairline-dark text-ink-muted-strong hover:text-white hover:bg-surface-elevated-dark">
                                            Riwayat
                                        </a>
                                    @endif

                                    @if(auth()->user()->isAdmin())
                                        <button type="button"
                                                @click="$dispatch('open-confirm-delete-vehicle', {
                                                    action: '{{ route('vehicles.destroy', $vehicle) }}',
                                                    method: 'DELETE',
                                                    title: 'Arsipkan Data Kendaraan',
                                                    message: 'Hapus (soft delete) kendaraan {{ $vehicle->plate_number }} ({{ $vehicle->test_number }})? Kendaraan dengan riwayat pengujian tetap dilindungi.'
                                                })"
                                                class="inline-flex items-center px-2.5 py-1.5 rounded-sm text-xs font-medium border border-status-tidak/40 text-status-tidak hover:bg-status-tidak/10">
                                            Hapus
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-ink-muted">
                                    Tidak ada data kendaraan yang cocok dengan kriteria pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($vehicles->hasPages())
                <div class="px-5 py-4 border-t border-hairline-dark">
                    {{ $vehicles->links() }}
                </div>
            @endif
        </div>
    </div>

    @if(auth()->user()->isAdmin())
        <x-confirm-modal name="delete-vehicle" confirmText="Ya, Arsipkan" variant="danger" />
    @endif
@endsection
