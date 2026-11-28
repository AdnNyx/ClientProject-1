@extends('layouts.app')

@section('title', 'Tambah Data Kendaraan')
@section('surface', 'light')

@section('content')
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-ink tracking-tight">Registrasi Kendaraan Baru</h1>
                <p class="mt-1 text-sm text-ink-muted">Lengkapi identitas kendaraan dan preset konfigurasi sumbu roda.</p>
            </div>
            <a href="{{ route('vehicles.index') }}" class="px-4 h-10 inline-flex items-center rounded-md border border-hairline-strong text-sm font-medium text-ink hover:bg-surface-soft-light">
                &larr; Kembali
            </a>
        </div>

        @if($errors->any())
            <x-alert type="error" surface="light" :dismissible="false">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form method="POST"
              action="{{ route('vehicles.store') }}"
              x-data="{
                  category: @js(old('vehicle_category', 'mobil_penumpang')),
                  axleCount: {{ (int) old('axle_count', 2) }},
                  tireCount: {{ (int) old('tire_count', 4) }},
                  applyPreset(axles, tires) {
                      this.axleCount = axles;
                      this.tireCount = tires;
                  },
                  onCategoryChange() {
                      if (this.category === 'mobil_penumpang') {
                          this.applyPreset(2, 4);
                      } else {
                          this.applyPreset(2, 6);
                      }
                  }
              }"
              class="bg-canvas-light border border-hairline-light rounded-lg p-6 space-y-6">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <div>
                    <label for="test_number" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">Nomor Uji (KIR)</label>
                    <input id="test_number" name="test_number" type="text" value="{{ old('test_number') }}" required
                           placeholder="JKT-20260010"
                           class="w-full h-10 px-3.5 rounded-md border border-hairline-strong text-sm font-mono-num uppercase text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                </div>

                <div>
                    <label for="plate_number" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">Nomor Polisi (TNKB)</label>
                    <input id="plate_number" name="plate_number" type="text" value="{{ old('plate_number') }}" required
                           placeholder="B 1234 PKB"
                           class="w-full h-10 px-3.5 rounded-md border border-hairline-strong text-sm font-mono-num uppercase text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                </div>

                <div>
                    <label for="chassis_number" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">Nomor Rangka (VIN)</label>
                    <input id="chassis_number" name="chassis_number" type="text" value="{{ old('chassis_number') }}" required
                           placeholder="MHKM5EA3JKJ001199"
                           class="w-full h-10 px-3.5 rounded-md border border-hairline-strong text-sm font-mono-num uppercase text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="vehicle_category" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">Kategori Kendaraan</label>
                    <select id="vehicle_category" name="vehicle_category" x-model="category" @change="onCategoryChange()" required
                            class="w-full h-10 px-3 rounded-md border border-hairline-strong text-sm text-ink bg-white focus:outline-none focus:ring-2 focus:ring-status-info">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="manufacture_year" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">Tahun Pembuatan</label>
                    <input id="manufacture_year" name="manufacture_year" type="number" min="1970" max="{{ now()->year + 1 }}" value="{{ old('manufacture_year', now()->year) }}" required
                           class="w-full h-10 px-3.5 rounded-md border border-hairline-strong text-sm font-mono-num text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                </div>

                <div>
                    <label for="brand" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">Merek Kendaraan</label>
                    <input id="brand" name="brand" type="text" value="{{ old('brand') }}" required placeholder="Hino / Toyota / Isuzu"
                           class="w-full h-10 px-3.5 rounded-md border border-hairline-strong text-sm text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                </div>

                <div>
                    <label for="model" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">Tipe / Model</label>
                    <input id="model" name="model" type="text" value="{{ old('model') }}" required placeholder="Dutro 130 HD / HiAce"
                           class="w-full h-10 px-3.5 rounded-md border border-hairline-strong text-sm text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                </div>
            </div>

            <div class="bg-surface-soft-light border border-hairline-light rounded-lg p-4 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-ink">Preset Konfigurasi Sumbu & Ban</span>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="applyPreset(2, 4)" class="px-2.5 py-1 rounded text-xs font-mono-num border border-hairline-strong bg-white hover:border-brand-active">
                            2 Sumbu / 4 Roda
                        </button>
                        <button type="button" @click="applyPreset(2, 5)" class="px-2.5 py-1 rounded text-xs font-mono-num border border-hairline-strong bg-white hover:border-brand-active">
                            2 Sumbu / 5 Roda (+Cadangan)
                        </button>
                        <button type="button" @click="applyPreset(2, 6)" class="px-2.5 py-1 rounded text-xs font-mono-num border border-hairline-strong bg-white hover:border-brand-active">
                            2 Sumbu / 6 Roda
                        </button>
                        <button type="button" @click="applyPreset(3, 8)" class="px-2.5 py-1 rounded text-xs font-mono-num border border-hairline-strong bg-white hover:border-brand-active">
                            3 Sumbu / 8 Roda
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="axle_count" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">Jumlah Sumbu Roda</label>
                        <input id="axle_count" name="axle_count" type="number" min="2" max="6" x-model.number="axleCount" required
                               class="w-full h-10 px-3.5 rounded-md border border-hairline-strong bg-white text-sm font-mono-num text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                    </div>

                    <div>
                        <label for="tire_count" class="block text-xs font-semibold uppercase tracking-wider text-ink-muted mb-1.5">Jumlah Ban Terpasang</label>
                        <input id="tire_count" name="tire_count" type="number" min="4" max="18" x-model.number="tireCount" required
                               class="w-full h-10 px-3.5 rounded-md border border-hairline-strong bg-white text-sm font-mono-num text-ink focus:outline-none focus:ring-2 focus:ring-status-info">
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-hairline-light flex justify-end gap-3">
                <a href="{{ route('vehicles.index') }}" class="px-5 h-10 inline-flex items-center rounded-md border border-hairline-strong text-sm font-medium text-ink hover:bg-surface-soft-light">
                    Batal
                </a>
                <button type="submit" class="px-6 h-10 rounded-md bg-brand hover:bg-brand-active text-ink text-sm font-semibold transition-colors">
                    Simpan Kendaraan
                </button>
            </div>
        </form>
    </div>
@endsection
